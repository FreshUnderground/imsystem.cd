<?php
/** Vues admin — utilisateurs */

function adminRenderUsersTab(PDO $db, string $tab): void
{
    require_once __DIR__ . '/../config/admin_auth.php';
    if ($tab !== 'users' && $tab !== 'users_form') {
        return;
    }
    if (!adminCan('users')) {
        echo '<div class="admin-alert err">Accès refusé.</div>';
        return;
    }

    $users = adminListUsers($db);
    $roles = adminRoleLabels();
    $hints = adminRoleHints();
    $editId = isset($_GET['edit_user']) ? (int)$_GET['edit_user'] : 0;
    $edit = $editId > 0 ? adminGetUser($db, $editId) : null;

    if ($tab === 'users_form' || $edit):
        $u = $edit ?: ['id' => 0, 'name' => '', 'email' => '', 'role' => '', 'roles' => [], 'is_active' => 1];
        $selected = adminUserRoles($u);
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2><?= $edit ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' ?></h2><p>Comptes back-office INVESTEE-GROUP — un ou plusieurs rôles, droits cumulés</p></div>
          <a href="?tab=users" class="btn btn-ghost btn-sm">Retour liste</a>
        </div>
        <div class="admin-card-body">
          <form method="post" class="admin-form admin-form-wide">
            <?= siteCsrfField() ?>
            <input type="hidden" name="action" value="save_admin_user" />
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>" />
            <div class="admin-grid-2">
              <div class="admin-field">
                <label>Nom</label>
                <input type="text" name="name" required value="<?= siteEscape($u['name'] ?? '') ?>" />
              </div>
              <div class="admin-field">
                <label>Email</label>
                <input type="email" name="email" required value="<?= siteEscape($u['email'] ?? '') ?>" />
              </div>
              <div class="admin-field">
                <label>Mot de passe<?= $edit ? ' (laisser vide pour ne pas changer)' : '' ?></label>
                <input type="password" name="password" <?= $edit ? '' : 'required' ?> autocomplete="new-password" minlength="8" />
              </div>
            </div>
            <div class="admin-field" style="margin-top:8px">
              <label>Rôles</label>
              <p class="admin-field-hint">Cochez un ou plusieurs rôles. Les accès s’additionnent. Super admin ouvre déjà tout.</p>
              <div class="admin-roles">
                <?php foreach ($roles as $rk => $rl): ?>
                <label class="admin-role-card">
                  <input type="checkbox" name="roles[]" value="<?= siteEscape($rk) ?>" <?= in_array($rk, $selected, true) ? 'checked' : '' ?> />
                  <span>
                    <strong><?= siteEscape($rl) ?></strong>
                    <small><?= siteEscape($hints[$rk] ?? '') ?></small>
                  </span>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <label class="admin-check"><input type="checkbox" name="is_active" value="1" <?= !empty($u['is_active']) ? 'checked' : '' ?> /> Compte actif</label>
            <div style="margin-top:16px">
              <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
          </form>
        </div>
      </div>
<?php
        return;
    endif;
?>
      <div class="admin-card">
        <div class="admin-card-head">
          <div><h2>Utilisateurs admin</h2><p>Plusieurs rôles par agent — les droits se cumulent</p></div>
          <a href="?tab=users_form" class="btn btn-primary btn-sm">+ Ajouter</a>
        </div>
        <div class="admin-card-body flush">
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Nom</th><th>Email</th><th>Rôles</th><th>Statut</th><th>Dernière connexion</th><th></th></tr></thead>
              <tbody>
              <?php foreach ($users as $u): ?>
                <tr>
                  <td><strong><?= siteEscape($u['name']) ?></strong></td>
                  <td><?= siteEscape($u['email']) ?></td>
                  <td>
                    <div class="admin-role-pills">
                    <?php foreach (adminUserRoles($u) as $rk): ?>
                      <span class="adm-badge <?= $rk === 'super_admin' ? 'ok' : 'role' ?>"><?= siteEscape($roles[$rk] ?? $rk) ?></span>
                    <?php endforeach; ?>
                    <?php if (!adminUserRoles($u)): ?>
                      <span class="adm-badge off">—</span>
                    <?php endif; ?>
                    </div>
                  </td>
                  <td><?php if ($u['is_active']): ?><span class="adm-badge ok">Actif</span><?php else: ?><span class="adm-badge off">Inactif</span><?php endif; ?></td>
                  <td><?= siteEscape($u['last_login_at'] ?? '—') ?></td>
                  <td class="adm-actions">
                    <a href="?tab=users_form&amp;edit_user=<?= (int)$u['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a>
                    <form method="post" style="display:inline" onsubmit="return confirm('Basculer le statut ?');">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="toggle_admin_user" />
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>" />
                      <button type="submit" class="btn btn-ghost btn-sm">Activer/Désactiver</button>
                    </form>
                    <form method="post" style="display:inline" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                      <?= siteCsrfField() ?>
                      <input type="hidden" name="action" value="delete_admin_user" />
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>" />
                      <button type="submit" class="btn btn-ghost btn-sm" style="color:#b91c1c">Supprimer</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$users): ?>
                <tr><td colspan="6">Aucun utilisateur. Le premier sera créé au prochain login via ADMIN_PASSWORD_HASH.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
<?php
}
