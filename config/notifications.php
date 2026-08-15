<?php
/**
 * Notifications internes IM-SYSTEM (tâches, alertes quotidiennes).
 */
require_once __DIR__ . '/site_helper.php';

function adminEnsureNotificationTables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $db->exec("CREATE TABLE IF NOT EXISTS t_admin_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(40) NOT NULL,
        title VARCHAR(190) NOT NULL,
        body TEXT NULL,
        link VARCHAR(255) NULL DEFAULT NULL,
        related_type VARCHAR(40) NULL DEFAULT NULL,
        related_id INT NULL DEFAULT NULL,
        alert_date DATE NULL DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_notif_user (user_id, is_read, created_at),
        UNIQUE KEY uq_notif_once (user_id, type, related_id, alert_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function adminNotifyUser(PDO $db, array $row): ?int
{
    adminEnsureNotificationTables($db);
    $userId = (int)($row['user_id'] ?? 0);
    if ($userId < 1) {
        return null;
    }
    $type = trim((string)($row['type'] ?? 'info'));
    $title = trim((string)($row['title'] ?? ''));
    if ($title === '') {
        return null;
    }
    $relatedId = isset($row['related_id']) ? (int)$row['related_id'] : 0;
    $alertDate = $row['alert_date'] ?? date('Y-m-d');
    try {
        $db->prepare(
            'INSERT IGNORE INTO t_admin_notifications
             (user_id, type, title, body, link, related_type, related_id, alert_date)
             VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $userId,
            $type,
            mb_substr($title, 0, 190),
            $row['body'] ?? null,
            $row['link'] ?? null,
            $row['related_type'] ?? null,
            $relatedId > 0 ? $relatedId : 0,
            $alertDate,
        ]);
        $id = (int)$db->lastInsertId();
        return $id > 0 ? $id : null;
    } catch (Throwable $e) {
        return null;
    }
}

function adminNotifyTaskCreated(PDO $db, int $taskId, array $task, array $assigneeIds, string $authorName = ''): void
{
    require_once __DIR__ . '/finance.php';
    $week = (string)($task['week_start'] ?? '');
    if ($week === '' && !empty($task['plan_week_id'])) {
        $st = $db->prepare('SELECT week_start FROM t_fin_plan_weeks WHERE id=?');
        $st->execute([(int)$task['plan_week_id']]);
        $week = (string)$st->fetchColumn();
    }
    $link = 'index.php?tab=finance_plan&week=' . urlencode($week !== '' ? $week : financeWeekStart());
    $jour = trim((string)($task['jour_prevu'] ?? ''));
    $prio = (string)($task['priorite'] ?? 'normale');
    $body = 'Tâche : ' . (string)($task['libelle'] ?? '')
        . ($jour !== '' ? "\nJour prévu : " . $jour : '')
        . ($prio !== 'normale' ? "\nPriorité : " . $prio : '')
        . ($authorName !== '' ? "\nAssignée par : " . $authorName : '');
    $today = date('Y-m-d');
    foreach ($assigneeIds as $uid) {
        $uid = (int)$uid;
        if ($uid < 1) {
            continue;
        }
        $inserted = adminNotifyUser($db, [
            'user_id' => $uid,
            'type' => 'task_created',
            'title' => 'Nouvelle tâche : ' . (string)($task['libelle'] ?? ''),
            'body' => $body,
            'link' => $link . '&notif=new',
            'related_type' => 'plan_task',
            'related_id' => $taskId,
            'alert_date' => $today,
        ]);
        if ($inserted) {
            adminTryMailNotification($db, $uid, 'Nouvelle tâche IM-SYSTEM', $body . "\n\nOuvrir : " . adminNotificationAbsoluteUrl($link));
        }
    }
}

function adminGenerateDailyTaskReminders(PDO $db): int
{
    adminEnsureNotificationTables($db);
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $today = date('Y-m-d');
    $created = 0;
    $tasks = financeListOpenAssignedTasks($db);
    foreach ($tasks as $task) {
        $createdAt = substr((string)($task['created_at'] ?? ''), 0, 10);
        if ($createdAt === $today) {
            continue;
        }
        $week = (string)($task['week_start'] ?? financeWeekStart());
        $link = 'index.php?tab=finance_plan&week=' . urlencode($week);
        $jour = trim((string)($task['jour_prevu'] ?? ''));
        $libelle = (string)($task['libelle'] ?? '');
        $body = 'Toujours à faire : ' . $libelle
            . ($jour !== '' ? "\nJour prévu : " . $jour : '')
            . "\nMarquez-la « Fait » dès qu’elle est réalisée.";
        foreach ($task['assignee_ids'] ?? [] as $uid) {
            $uid = (int)$uid;
            if ($uid < 1) {
                continue;
            }
            $id = adminNotifyUser($db, [
                'user_id' => $uid,
                'type' => 'task_reminder',
                'title' => 'Rappel tâche : ' . $libelle,
                'body' => $body,
                'link' => $link,
                'related_type' => 'plan_task',
                'related_id' => (int)$task['id'],
                'alert_date' => $today,
            ]);
            if ($id) {
                $created++;
            }
        }
    }
    return $created;
}

function adminListNotifications(PDO $db, int $userId, int $limit = 30, bool $unreadOnly = false): array
{
    adminEnsureNotificationTables($db);
    $sql = 'SELECT * FROM t_admin_notifications WHERE user_id=?';
    if ($unreadOnly) {
        $sql .= ' AND is_read=0';
    }
    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(100, $limit));
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function adminCountUnreadNotifications(PDO $db, int $userId): int
{
    adminEnsureNotificationTables($db);
    $stmt = $db->prepare('SELECT COUNT(*) FROM t_admin_notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function adminMarkNotificationRead(PDO $db, int $id, int $userId): void
{
    if ($id < 1 || $userId < 1) {
        return;
    }
    adminEnsureNotificationTables($db);
    $db->prepare('UPDATE t_admin_notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([$id, $userId]);
}

function adminMarkAllNotificationsRead(PDO $db, int $userId): void
{
    if ($userId < 1) {
        return;
    }
    adminEnsureNotificationTables($db);
    $db->prepare('UPDATE t_admin_notifications SET is_read=1 WHERE user_id=? AND is_read=0')->execute([$userId]);
}

function adminDeleteNotificationsForTask(PDO $db, int $taskId): void
{
    try {
        $db->prepare("DELETE FROM t_admin_notifications WHERE related_type='plan_task' AND related_id=?")
            ->execute([$taskId]);
    } catch (Throwable $e) {
    }
}

function adminNotificationAbsoluteUrl(string $path): string
{
    $app = require __DIR__ . '/app.php';
    $base = rtrim((string)($app['base_url'] ?? ''), '/');
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    if (str_starts_with($path, 'index.php')) {
        return $base . '/admin/' . ltrim($path, '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function adminTryMailNotification(PDO $db, int $userId, string $subject, string $body): void
{
    try {
        $st = $db->prepare('SELECT email, name FROM t_admin_users WHERE id=? AND is_active=1');
        $st->execute([$userId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            return;
        }
        $to = trim((string)($u['email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $app = require __DIR__ . '/app.php';
        $host = parse_url($app['base_url'] ?? 'http://localhost', PHP_URL_HOST) ?: 'localhost';
        $headers = [
            'From: IM-SYSTEM <noreply@' . $host . '>',
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: IM-SYSTEM',
        ];
        $hello = 'Bonjour ' . (string)($u['name'] ?? '') . ",\n\n";
        @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $hello . $body . "\n\n— IM-SYSTEM / INVESTEE-GROUP", implode("\r\n", $headers));
    } catch (Throwable $e) {
    }
}

function adminFormatNotificationTime(string $dt): string
{
    $ts = strtotime($dt);
    if (!$ts) {
        return $dt;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'À l’instant';
    }
    if ($diff < 3600) {
        return (int)floor($diff / 60) . ' min';
    }
    if ($diff < 86400) {
        return (int)floor($diff / 3600) . ' h';
    }
    return date('d/m H:i', $ts);
}
