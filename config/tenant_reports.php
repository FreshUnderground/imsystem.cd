<?php
/**
 * Moteur de rapports analytiques multi-modules (lecture BD tenant).
 */
require_once __DIR__ . '/crm.php';
require_once __DIR__ . '/licence.php';
require_once __DIR__ . '/licence_provision.php';
// tenant_anomalies.php est chargé à la demande (évite cycle si déjà inclus)

function tenantReportTableExists(PDO $pdo, string $table): bool
{
    try {
        $st = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function tenantReportSafeQuery(PDO $pdo, string $sql, array $params = []): array
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function tenantReportSafeScalar(PDO $pdo, string $sql, array $params = [], $default = 0)
{
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false || $v === null ? $default : $v;
    } catch (Throwable $e) {
        return $default;
    }
}

/** @return array{code:string,title:string,kpis:array,rows:array,alerts:array,advice:array,meta?:array,error?:string} */
function tenantReportSection(string $code, string $title, array $kpis = [], array $rows = [], array $alerts = [], array $advice = [], array $meta = []): array
{
    $out = compact('code', 'title', 'kpis', 'rows', 'alerts', 'advice');
    if ($meta !== []) {
        $out['meta'] = $meta;
    }
    return $out;
}

function tenantReportBuildStocks(PDO $pdo, string $from, string $to): array
{
    if (!tenantReportTableExists($pdo, 't_mouvements_stock') && !tenantReportTableExists($pdo, 'tproduit')) {
        return tenantReportSection('stocks', 'Stocks', [], [], ['Table stocks indisponible'], []);
    }
    $moves = (int)tenantReportSafeScalar($pdo,
        "SELECT COUNT(*) FROM t_mouvements_stock WHERE DATE(date_mouvement) BETWEEN ? AND ?",
        [$from, $to], 0);
    $pertes = (float)tenantReportSafeScalar($pdo,
        tenantReportTableExists($pdo, 'tperdu')
            ? "SELECT COALESCE(SUM(qte_),0) FROM tperdu WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?"
            : "SELECT 0",
        [$from, $to], 0);
    $volsQte = 0.0;
    $volsRows = [];
    if (tenantReportTableExists($pdo, 'tperdu')) {
        $volsQte = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte_),0) FROM tperdu
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
               AND (LOWER(COALESCE(motif,'')) LIKE '%vol%' OR LOWER(COALESCE(type_perte,'')) LIKE '%vol%'
                    OR LOWER(COALESCE(observation,'')) LIKE '%vol%' OR LOWER(COALESCE(raison,'')) LIKE '%vol%')",
            [$from, $to], 0);
        $volsRows = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(designation, produit, '') AS produit, COALESCE(qte_,0) AS qte,
                    COALESCE(motif, type_perte, raison, '') AS motif, DATE(COALESCE(dateOps, date_)) AS jour
             FROM tperdu
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
               AND (LOWER(COALESCE(motif,'')) LIKE '%vol%' OR LOWER(COALESCE(type_perte,'')) LIKE '%vol%'
                    OR LOWER(COALESCE(observation,'')) LIKE '%vol%' OR LOWER(COALESCE(raison,'')) LIKE '%vol%')
             ORDER BY qte_ DESC LIMIT 10",
            [$from, $to]
        );
    }
    $sorties = (int)tenantReportSafeScalar($pdo,
        "SELECT COUNT(*) FROM t_mouvements_stock WHERE DATE(date_mouvement) BETWEEN ? AND ? AND UPPER(type_mouvement) LIKE '%SORTIE%'",
        [$from, $to], 0);
    $ruptures = (int)tenantReportSafeScalar($pdo,
        tenantReportTableExists($pdo, 'tproduit')
            ? "SELECT COUNT(*) FROM tproduit WHERE COALESCE(stock,0) <= 0"
            : "SELECT 0",
        [], 0);
    $lowStock = tenantReportSafeQuery($pdo,
        tenantReportTableExists($pdo, 'tproduit')
            ? "SELECT designation, stock, cicursale FROM tproduit WHERE COALESCE(stock,0) > 0 AND COALESCE(stock,0) <= 5 ORDER BY stock ASC LIMIT 15"
            : "SELECT 1 WHERE 0"
    );
    $slowMoving = tenantReportSafeQuery($pdo,
        (tenantReportTableExists($pdo, 'tproduit') && tenantReportTableExists($pdo, 'tfacure'))
            ? "SELECT p.designation, p.stock, p.cicursale
               FROM tproduit p
               WHERE COALESCE(p.stock,0) > 0
                 AND NOT EXISTS (
                   SELECT 1 FROM tfacure f
                   WHERE TRIM(f.designation) = TRIM(p.designation)
                     AND DATE(COALESCE(f.dateOps, f.date_)) BETWEEN ? AND ?
                 )
               ORDER BY p.stock DESC LIMIT 10"
            : "SELECT 1 WHERE 0",
        [$from, $to]
    );
    $alerts = [];
    $advice = [];
    if ($volsQte > 0) {
        $alerts[] = 'Vols / pertes signalés « vol » : ' . number_format($volsQte, 2) . ' unités sur la période.';
        $advice[] = 'Enquêter sur les sorties non justifiées, caméras / contrôles d’accès et inventaire surprise.';
    }
    if ($pertes > 0) {
        $alerts[] = 'Pertes enregistrées sur la période : ' . number_format($pertes, 2) . ' (qté).';
        $advice[] = 'Renforcer le contrôle des sorties et inventaires physiques hebdomadaires.';
    }
    if ($ruptures > 0) {
        $alerts[] = $ruptures . ' produit(s) en rupture (stock ≤ 0).';
        $advice[] = 'Prioriser le réapprovisionnement des articles à forte rotation.';
    }
    if (count($lowStock) > 0) {
        $alerts[] = count($lowStock) . ' produit(s) en stock bas (≤ 5).';
        $advice[] = 'Planifier un réapprovisionnement pour les articles critiques.';
    }
    if (count($slowMoving) > 0) {
        $alerts[] = count($slowMoving) . ' produit(s) dormants (en stock, 0 vente sur la période).';
        $advice[] = 'Promouvoir ou liquider le stock dormant pour libérer de la trésorerie.';
    }
    if ($sorties > 100 && $moves > 0 && ($sorties / max(1, $moves)) > 0.7) {
        $alerts[] = 'Proportion élevée de sorties stock (' . round(100 * $sorties / max(1, $moves)) . '%). Surveiller vols / fuites.';
    }
    $topMoves = tenantReportSafeQuery($pdo,
        "SELECT type_mouvement, COUNT(*) AS nb, COALESCE(SUM(montant_total),0) AS montant
         FROM t_mouvements_stock WHERE DATE(date_mouvement) BETWEEN ? AND ?
         GROUP BY type_mouvement ORDER BY nb DESC LIMIT 10",
        [$from, $to]
    );
    $rows = array_merge(
        array_map(static fn($r) => ['Type' => $r['type_mouvement'] ?? '', 'Nb' => $r['nb'] ?? 0, 'Montant' => number_format((float)($r['montant'] ?? 0), 2)], $topMoves),
        array_map(static fn($r) => ['Produit' => $r['designation'] ?? '', 'Stock' => $r['stock'] ?? 0, 'Site' => $r['cicursale'] ?? '', 'Note' => 'Stock bas'], $lowStock),
        array_map(static fn($r) => ['Produit' => $r['designation'] ?? '', 'Stock' => $r['stock'] ?? 0, 'Site' => $r['cicursale'] ?? '', 'Note' => 'Dormant'], $slowMoving),
        array_map(static fn($r) => ['Produit' => $r['produit'] ?? '', 'Stock' => $r['qte'] ?? 0, 'Site' => $r['jour'] ?? '', 'Note' => 'Vol: ' . ($r['motif'] ?? '')], $volsRows)
    );
    return tenantReportSection('stocks', 'Stocks, pertes & vols', [
        ['label' => 'Mouvements', 'value' => $moves],
        ['label' => 'Sorties', 'value' => $sorties],
        ['label' => 'Pertes (qté)', 'value' => number_format($pertes, 2)],
        ['label' => 'Vols (qté)', 'value' => number_format($volsQte, 2)],
        ['label' => 'Ruptures', 'value' => $ruptures],
        ['label' => 'Stock bas', 'value' => count($lowStock)],
        ['label' => 'Dormants', 'value' => count($slowMoving)],
    ], $rows, $alerts, $advice);
}

function tenantReportBuildFacturation(PDO $pdo, string $from, string $to): array
{
    if (!tenantReportTableExists($pdo, 'tfacure')) {
        return tenantReportSection('facturation', 'Ventes / Facturation', [], [], ['Table tfacure indisponible'], []);
    }
    $ca = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
           AND LOWER(TRIM(COALESCE(validation,''))) IN ('valider','validee','valide','oui','')",
        [$from, $to], 0);
    // Si validation filtre trop strict, recalcul sans filtre validation
    if ($ca <= 0) {
        $ca = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }
    $nb = (int)tenantReportSafeScalar($pdo,
        "SELECT COUNT(DISTINCT codeOps) FROM tfacure WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$from, $to], 0);
    $avgTicket = $nb > 0 ? $ca / $nb : 0.0;
    $days = max(1, (int)((strtotime($to) - strtotime($from)) / 86400) + 1);
    $prevFrom = date('Y-m-d', strtotime($from . ' -' . $days . ' days'));
    $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
    $caPrev = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$prevFrom, $prevTo], 0);
    $trendPct = $caPrev > 0 ? (($ca - $caPrev) / $caPrev) * 100 : 0.0;
    $topProducts = tenantReportSafeQuery($pdo,
        "SELECT designation, SUM(qte) AS qte, SUM(qte * pu - COALESCE(reduction,0)) AS ca
         FROM tfacure WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
         GROUP BY designation ORDER BY ca DESC LIMIT 10",
        [$from, $to]
    );
    $alerts = [];
    $advice = [];
    if ($caPrev > 0 && $ca < $caPrev * 0.6) {
        $alerts[] = 'Chute CA > 40 % vs période précédente (' . number_format($caPrev, 2) . ' → ' . number_format($ca, 2) . ').';
        $advice[] = 'Analyser les jours faibles, promotions, ruptures stock et absences caissiers.';
    } elseif ($trendPct <= -20) {
        $alerts[] = 'Baisse CA de ' . round($trendPct, 1) . '% vs période comparable.';
        $advice[] = 'Relancer les top produits et vérifier la présence commerciale.';
    } elseif ($trendPct >= 30) {
        $advice[] = 'Hausse CA de ' . round($trendPct, 1) . '% — sécuriser le stock des bestsellers.';
    }
    if ($ca > 0 && $nb === 0) {
        $alerts[] = 'CA présent sans tickets distincts — vérifier la cohérence des codeOps.';
    }
    $byDay = tenantReportSafeQuery($pdo,
        "SELECT DATE(COALESCE(dateOps, date_)) AS jour, COUNT(DISTINCT codeOps) AS tickets,
                COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) AS ca
         FROM tfacure WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
         GROUP BY DATE(COALESCE(dateOps, date_)) ORDER BY jour DESC LIMIT 14",
        [$from, $to]
    );
    $avg = 0.0;
    if ($byDay) {
        $avg = array_sum(array_map(static fn($r) => (float)$r['ca'], $byDay)) / count($byDay);
        foreach ($byDay as $d) {
            if ($avg > 0 && (float)$d['ca'] > $avg * 2.5) {
                $alerts[] = 'Pic de vente inhabituel le ' . $d['jour'] . ' (' . number_format((float)$d['ca'], 2) . ') — vérifier annulations / doublons.';
                break;
            }
            if ($avg > 0 && (float)$d['ca'] < $avg * 0.3 && (float)$d['ca'] > 0) {
                $alerts[] = 'Journée très faible le ' . $d['jour'] . ' (' . number_format((float)$d['ca'], 2) . ').';
                break;
            }
        }
    }
    if ($topProducts !== [] && empty($advice)) {
        $advice[] = 'Concentrer les promotions sur les 3 premiers produits et surveiller les marges.';
    }
    if ($ca > 0 && empty($advice)) {
        $advice[] = 'Maintenir le suivi quotidien du CA et comparer aux objectifs mensuels.';
    }
    $rows = array_merge(
        array_map(static fn($r) => [
            'Jour' => $r['jour'] ?? '',
            'Tickets' => $r['tickets'] ?? 0,
            'CA' => number_format((float)($r['ca'] ?? 0), 2),
        ], $byDay),
        array_map(static fn($r) => [
            'Jour' => 'TOP',
            'Tickets' => number_format((float)($r['qte'] ?? 0), 2),
            'CA' => ($r['designation'] ?? '') . ' · ' . number_format((float)($r['ca'] ?? 0), 2),
        ], $topProducts)
    );
    return tenantReportSection('facturation', 'Ventes / Facturation', [
        ['label' => 'CA période', 'value' => number_format($ca, 2)],
        ['label' => 'Tickets', 'value' => $nb],
        ['label' => 'Panier moyen', 'value' => number_format($avgTicket, 2)],
        ['label' => 'CA préc. (' . $days . 'j)', 'value' => number_format($caPrev, 2)],
        ['label' => 'Tendance', 'value' => ($trendPct >= 0 ? '+' : '') . round($trendPct, 1) . '%'],
    ], $rows, $alerts, $advice);
}

function tenantReportBuildCaisse(PDO $pdo, string $from, string $to): array
{
    $alerts = [];
    $advice = [];
    $hasCloture = tenantReportTableExists($pdo, 'tcloture');
    $hasCaisse = tenantReportTableExists($pdo, 'tcaisse');
    $hasEntreesView = tenantReportTableExists($pdo, 'v_entrees_caisse');
    $hasSortiesView = tenantReportTableExists($pdo, 'v_sorties_caisse');
    if (!$hasCloture && !$hasCaisse && !$hasEntreesView && !$hasSortiesView) {
        return tenantReportSection('caisse', 'Caisse & clôtures', [], [], ['Tables / vues caisse indisponibles'], []);
    }

    $clotures = [];
    $ecarts = 0;
    $entrees = 0.0;
    $sorties = 0.0;
    if ($hasCloture) {
        $clotures = tenantReportSafeQuery($pdo,
            "SELECT dateOps, cicursale, devise, montantDu, montantRemis, totEntrees, totsorties,
                    (montantRemis - montantDu) AS ecart
             FROM tcloture WHERE dateOps BETWEEN ? AND ? ORDER BY dateOps DESC LIMIT 30",
            [$from, $to]
        );
        foreach ($clotures as $c) {
            $ecart = abs((float)($c['ecart'] ?? 0));
            $du = abs((float)($c['montantDu'] ?? 0));
            if ($ecart > 5 || ($du > 0 && $ecart / $du > 0.02)) {
                $ecarts++;
            }
        }
        $entrees = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(totEntrees),0) FROM tcloture WHERE dateOps BETWEEN ? AND ?",
            [$from, $to], 0);
        $sorties = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(totsorties),0) FROM tcloture WHERE dateOps BETWEEN ? AND ?",
            [$from, $to], 0);
    }

    $mouvementsSortie = 0.0;
    $mouvementsEntree = 0.0;
    $topSorties = [];
    if ($hasCaisse) {
        $mouvementsSortie = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE' AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
        $mouvementsEntree = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='ENTREE' AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
        $topSorties = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(libelle, motif, description, 'Sortie') AS libelle,
                    COALESCE(SUM(montant),0) AS montant, COUNT(*) AS nb
             FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE' AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
             GROUP BY COALESCE(libelle, motif, description, 'Sortie')
             ORDER BY montant DESC LIMIT 10",
            [$from, $to]
        );
        if ($mouvementsSortie > 0 && $mouvementsEntree > 0 && $mouvementsSortie > $mouvementsEntree * 1.3) {
            $alerts[] = 'Sorties de caisse > 130 % des entrées (risque de dépenses excessives).';
            $advice[] = 'Valider chaque sortie > moyenne et plafonner les dépenses non budgétées.';
        }
    }

    // Catégorisation par origine (vues unifiées — même logique que l'app)
    $byOrigine = tenantReportCaisseByOrigine($pdo, $from, $to);
    if ($byOrigine['entrees'] !== [] || $byOrigine['sorties'] !== []) {
        $entreesViewTotal = array_sum(array_map(static fn($r) => (float)$r['montant'], $byOrigine['entrees']));
        $sortiesViewTotal = array_sum(array_map(static fn($r) => (float)$r['montant'], $byOrigine['sorties']));
        if ($mouvementsEntree <= 0 && $entreesViewTotal > 0) {
            $mouvementsEntree = $entreesViewTotal;
        }
        if ($mouvementsSortie <= 0 && $sortiesViewTotal > 0) {
            $mouvementsSortie = $sortiesViewTotal;
        }
    }

    if ($ecarts > 0) {
        $alerts[] = $ecarts . ' clôture(s) avec écart significatif (> 2 % ou > 5). Risque de fraude / erreur de caisse.';
        $advice[] = 'Recouper les clôtures avec les tickets cash et former les caissiers.';
    }
    if ($hasCloture && count($clotures) === 0) {
        $alerts[] = 'Aucune clôture de caisse sur la période — discipline de clôture à renforcer.';
        $advice[] = 'Imposer une clôture quotidienne obligatoire par point de vente.';
    }
    if (count($byOrigine['entrees']) >= 1) {
        $topIn = $byOrigine['entrees'][0];
        $advice[] = 'Principale origine d\'entrées : ' . ($topIn['origine'] ?? '') . ' (' . number_format((float)($topIn['montant'] ?? 0), 2) . ').';
    }
    if (count($byOrigine['sorties']) >= 1) {
        $topOut = $byOrigine['sorties'][0];
        if ((float)($topOut['montant'] ?? 0) > 0) {
            $advice[] = 'Principale origine de sorties : ' . ($topOut['origine'] ?? '') . ' — contrôler les justifications.';
        }
    }

    $rows = [];
    foreach ($byOrigine['entrees'] as $r) {
        $rows[] = [
            'Sens' => 'ENTREE',
            'Origine' => $r['origine'] ?? '',
            'Nb' => (string)($r['nb'] ?? 0),
            'Montant' => number_format((float)($r['montant'] ?? 0), 2),
            'Site' => '',
            'Écart' => '',
        ];
    }
    foreach ($byOrigine['sorties'] as $r) {
        $rows[] = [
            'Sens' => 'SORTIE',
            'Origine' => $r['origine'] ?? '',
            'Nb' => (string)($r['nb'] ?? 0),
            'Montant' => number_format((float)($r['montant'] ?? 0), 2),
            'Site' => '',
            'Écart' => '',
        ];
    }
    foreach ($clotures as $r) {
        $rows[] = [
            'Sens' => 'CLOTURE',
            'Origine' => $r['dateOps'] ?? '',
            'Nb' => $r['devise'] ?? '',
            'Montant' => number_format((float)($r['montantRemis'] ?? 0), 2),
            'Site' => $r['cicursale'] ?? '',
            'Écart' => number_format((float)($r['ecart'] ?? 0), 2),
        ];
    }
    foreach ($topSorties as $r) {
        $rows[] = [
            'Sens' => 'SORTIE',
            'Origine' => $r['libelle'] ?? '',
            'Nb' => (string)($r['nb'] ?? 0),
            'Montant' => number_format((float)($r['montant'] ?? 0), 2),
            'Site' => 'tcaisse',
            'Écart' => '',
        ];
    }

    return tenantReportSection('caisse', 'Caisse, origines & clôtures', [
        ['label' => 'Clôtures', 'value' => count($clotures)],
        ['label' => 'Entrées clôture', 'value' => number_format($entrees, 2)],
        ['label' => 'Sorties clôture', 'value' => number_format($sorties, 2)],
        ['label' => 'Mvt entrées', 'value' => number_format($mouvementsEntree, 2)],
        ['label' => 'Mvt sorties', 'value' => number_format($mouvementsSortie, 2)],
        ['label' => 'Origines', 'value' => count($byOrigine['entrees']) + count($byOrigine['sorties'])],
        ['label' => 'Écarts suspects', 'value' => $ecarts],
    ], $rows, $alerts, $advice, [
        'by_origine' => $byOrigine,
    ]);
}

/**
 * Agrège entrées/sorties caisse par origine (vues unifiées app).
 * @return array{entrees:list<array>,sorties:list<array>}
 */
function tenantReportCaisseByOrigine(PDO $pdo, string $from, string $to): array
{
    $entrees = [];
    $sorties = [];
    if (tenantReportTableExists($pdo, 'v_entrees_caisse')) {
        $entrees = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine,
                    COUNT(*) AS nb,
                    COALESCE(SUM(Montant),0) AS montant
             FROM v_entrees_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN ? AND ?
             GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre')
             ORDER BY montant DESC",
            [$from, $to]
        );
    }
    if (tenantReportTableExists($pdo, 'v_sorties_caisse')) {
        $sorties = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine,
                    COUNT(*) AS nb,
                    COALESCE(SUM(Montant),0) AS montant
             FROM v_sorties_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN ? AND ?
             GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre')
             ORDER BY montant DESC",
            [$from, $to]
        );
    }
    // Fallback tcaisse si pas de vues (colonne origine éventuelle)
    if ($entrees === [] && $sorties === [] && tenantReportTableExists($pdo, 'tcaisse')) {
        $hasOrigine = false;
        try {
            $col = $pdo->query("SHOW COLUMNS FROM tcaisse LIKE 'origine'");
            $hasOrigine = $col && $col->fetch();
        } catch (Throwable $e) {
        }
        if ($hasOrigine) {
            $entrees = tenantReportSafeQuery($pdo,
                "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine, COUNT(*) AS nb, COALESCE(SUM(montant),0) AS montant
                 FROM tcaisse WHERE UPPER(TYPE_OPERATION)='ENTREE'
                   AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
                 GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre') ORDER BY montant DESC",
                [$from, $to]
            );
            $sorties = tenantReportSafeQuery($pdo,
                "SELECT COALESCE(NULLIF(TRIM(origine),''), 'autre') AS origine, COUNT(*) AS nb, COALESCE(SUM(montant),0) AS montant
                 FROM tcaisse WHERE UPPER(TYPE_OPERATION)='SORTIE'
                   AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
                 GROUP BY COALESCE(NULLIF(TRIM(origine),''), 'autre') ORDER BY montant DESC",
                [$from, $to]
            );
        }
    }
    return [
        'entrees' => array_map(static fn($r) => [
            'origine' => (string)($r['origine'] ?? 'autre'),
            'nb' => (int)($r['nb'] ?? 0),
            'montant' => (float)($r['montant'] ?? 0),
        ], $entrees),
        'sorties' => array_map(static fn($r) => [
            'origine' => (string)($r['origine'] ?? 'autre'),
            'nb' => (int)($r['nb'] ?? 0),
            'montant' => (float)($r['montant'] ?? 0),
        ], $sorties),
    ];
}

function tenantReportBuildCompta(PDO $pdo, string $from, string $to): array
{
    $alerts = [];
    $advice = [];
    $hasJournal = tenantReportTableExists($pdo, 't_journal_comptable');
    $hasCaisse = tenantReportTableExists($pdo, 'tcaisse');
    $hasFacure = tenantReportTableExists($pdo, 'tfacure');

    $debits = 0.0;
    $credits = 0.0;
    $byDay = [];
    if ($hasJournal) {
        $debits = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM t_journal_comptable
             WHERE date_piece BETWEEN ? AND ? AND LOWER(type_ecriture)='debit'",
            [$from, $to], 0);
        $credits = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM t_journal_comptable
             WHERE date_piece BETWEEN ? AND ? AND LOWER(type_ecriture)='credit'",
            [$from, $to], 0);
        $byDay = tenantReportSafeQuery($pdo,
            "SELECT date_piece, SUM(CASE WHEN LOWER(type_ecriture)='debit' THEN montant ELSE 0 END) AS depenses,
                    SUM(CASE WHEN LOWER(type_ecriture)='credit' THEN montant ELSE 0 END) AS recettes
             FROM t_journal_comptable WHERE date_piece BETWEEN ? AND ?
             GROUP BY date_piece ORDER BY date_piece DESC LIMIT 30",
            [$from, $to]
        );
    }

    // Bénéfice opérationnel façon Boss dashboard : CA − sorties caisse
    $ca = 0.0;
    $depensesCaisse = 0.0;
    if ($hasFacure) {
        $ca = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }
    if ($hasCaisse) {
        $depensesCaisse = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE' AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }
    $beneficeOps = $ca - $depensesCaisse;
    $beneficeJournal = $credits - $debits;

    $avgDep = 0.0;
    if ($byDay) {
        $avgDep = array_sum(array_map(static fn($r) => (float)$r['depenses'], $byDay)) / max(1, count($byDay));
    }
    foreach ($byDay as $d) {
        if ($avgDep > 0 && (float)$d['depenses'] > $avgDep * 2) {
            $alerts[] = 'Dépense excessive le ' . $d['date_piece'] . ' (' . number_format((float)$d['depenses'], 2) . ' vs moy. ' . number_format($avgDep, 2) . ').';
            $advice[] = 'Valider les pièces justificatives et plafonner les sorties de caisse.';
            break;
        }
    }
    if ($depensesCaisse > 0 && $ca > 0 && $depensesCaisse > $ca * 0.8) {
        $alerts[] = 'Dépenses caisse = ' . round(100 * $depensesCaisse / max(1, $ca), 1) . '% du CA — niveau élevé.';
        $advice[] = 'Classer les sorties (fixes / variables) et couper les postes non productifs.';
    }
    if ($beneficeOps < 0) {
        $alerts[] = 'Résultat opérationnel négatif (CA − sorties) : ' . number_format($beneficeOps, 2);
        $advice[] = 'Réduire les charges non essentielles et revoir la politique de prix.';
    } elseif ($ca > 0) {
        $marge = 100 * $beneficeOps / max(1, $ca);
        $advice[] = 'Marge opérationnelle estimée : ' . round($marge, 1) . '% — réinvestir une part dans le stock stratégique.';
    }
    if (!$hasJournal && !$hasCaisse && !$hasFacure) {
        return tenantReportSection('comptabilite', 'Comptabilité', [], [], ['Aucune table compta / caisse / ventes'], []);
    }

    return tenantReportSection('comptabilite', 'Comptabilité, dépenses & bénéfices', [
        ['label' => 'CA (ventes)', 'value' => number_format($ca, 2)],
        ['label' => 'Dépenses caisse', 'value' => number_format($depensesCaisse, 2)],
        ['label' => 'Bénéfice ops.', 'value' => number_format($beneficeOps, 2)],
        ['label' => 'Débits journal', 'value' => number_format($debits, 2)],
        ['label' => 'Crédits journal', 'value' => number_format($credits, 2)],
        ['label' => 'Résultat journal', 'value' => number_format($beneficeJournal, 2)],
    ], array_map(static fn($r) => [
        'Date' => $r['date_piece'] ?? '',
        'Dépenses' => number_format((float)($r['depenses'] ?? 0), 2),
        'Recettes' => number_format((float)($r['recettes'] ?? 0), 2),
    ], array_slice($byDay, 0, 14)), $alerts, $advice);
}

function tenantReportBuildClientele(PDO $pdo, string $from, string $to): array
{
    $alerts = [];
    $advice = [];
    $impayes = 0.0;
    $rows = [];
    if (tenantReportTableExists($pdo, 'tfacture_credit')) {
        $impayes = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tfacture_credit WHERE COALESCE(solde, montant, 0) > 0",
            [], 0);
        $rows = tenantReportSafeQuery($pdo,
            "SELECT client, COALESCE(solde, montant, 0) AS solde, date_ FROM tfacture_credit
             WHERE COALESCE(solde, montant, 0) > 0 ORDER BY solde DESC LIMIT 15"
        );
    } elseif (tenantReportTableExists($pdo, 'tclient')) {
        $rows = tenantReportSafeQuery($pdo, "SELECT nom, telephone, cicursale FROM tclient ORDER BY id DESC LIMIT 15");
    } else {
        return tenantReportSection('clientele', 'Clientèle', [], [], ['Module clientèle sans tables'], []);
    }
    if ($impayes > 0) {
        $alerts[] = 'Créances ouvertes : ' . number_format($impayes, 2);
        $advice[] = 'Relancer les clients en retard et bloquer les nouveaux crédits si nécessaire.';
    }
    return tenantReportSection('clientele', 'Clientèle & crédits', [
        ['label' => 'Impayés estimés', 'value' => number_format($impayes, 2)],
        ['label' => 'Lignes listées', 'value' => count($rows)],
    ], array_map(static function ($r) {
        $out = [];
        foreach ($r as $k => $v) {
            $out[(string)$k] = is_numeric($v) ? number_format((float)$v, 2) : (string)$v;
        }
        return $out;
    }, $rows), $alerts, $advice);
}

function tenantReportBuildGenericModule(PDO $pdo, string $code, string $title, array $tables, string $from, string $to): array
{
    $found = [];
    $counts = [];
    foreach ($tables as $t) {
        if (tenantReportTableExists($pdo, $t)) {
            $found[] = $t;
            $counts[$t] = (int)tenantReportSafeScalar($pdo, "SELECT COUNT(*) FROM `{$t}`", [], 0);
        }
    }
    if (!$found) {
        return tenantReportSection($code, $title, [], [], ["Aucune table {$code} détectée"], []);
    }
    $kpis = [];
    $rows = [];
    foreach ($counts as $t => $n) {
        $kpis[] = ['label' => $t, 'value' => $n];
        $rows[] = ['Table' => $t, 'Enregistrements' => $n];
    }
    $advice = ['Exploiter les données métier ' . $title . ' dans le suivi consultance mensuel.'];
    return tenantReportSection($code, $title, $kpis, $rows, [], $advice);
}

/**
 * Construit le rapport complet pour un client CRM.
 * @return array{client:array,period:array,modules:list<string>,sections:list<array>,alerts:list<string>,advice:list<string>,generated_at:string,error?:string}
 */
function tenantReportBuildForClient(PDO $siteDb, int $clientId, string $from, string $to, ?array $onlyModules = null): array
{
    $client = crmGetClient($siteDb, $clientId);
    if (!$client) {
        return ['client' => [], 'period' => compact('from', 'to'), 'modules' => [], 'sections' => [], 'alerts' => ['Client introuvable'], 'advice' => [], 'generated_at' => date('c'), 'error' => 'client'];
    }
    $hasExplicitModules = trim((string)($client['modules_json'] ?? '')) !== '';
    $modules = crmClientModuleCodes($siteDb, $clientId);
    $forcedOnly = $onlyModules !== null && $onlyModules !== [];
    if ($forcedOnly) {
        $modules = array_values(array_intersect(
            $onlyModules,
            ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele', 'scolaire', 'hotel', 'salle_fetes', 'personnel', 'vehicules', 'pos_restaurant', 'rapports']
        ));
    }
    $known = ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele', 'scolaire', 'hotel', 'salle_fetes', 'personnel', 'vehicules', 'pos_restaurant', 'rapports'];
    if (!$forcedOnly) {
        $modules = array_values(array_intersect($modules, $known));
    }
    if ($modules === []) {
        $modules = $forcedOnly
            ? array_values(array_intersect($onlyModules ?? [], $known))
            : ['stocks', 'facturation', 'caisse', 'comptabilite', 'clientele'];
    } elseif (!$hasExplicitModules && !$forcedOnly) {
        // Modules licence ERP souvent nommés autrement → garantir le cœur suivi
        $modules = array_values(array_unique(array_merge(['stocks', 'facturation', 'caisse', 'comptabilite'], $modules)));
    }

    $conn = crmTenantConnectForClient($siteDb, $clientId);
    $pdo = $conn['pdo'];
    if (!$pdo) {
        $hintDb = $conn['database_name'] !== '' ? $conn['database_name'] : crmClientResolvedDatabaseName($client);
        $detail = $conn['error'] ?: (
            $hintDb !== ''
                ? 'Base tenant inaccessible (« ' . $hintDb . ' »). Vérifier TENANT_DB_* et que la BD existe.'
                : 'Aucune BD tenant configurée sur la fiche client. Renseigner « BD tenant » (sans licence) ou lier une licence.'
        );
        return [
            'client' => $client,
            'period' => ['from' => $from, 'to' => $to],
            'modules' => $modules,
            'sections' => [],
            'alerts' => [$detail],
            'advice' => [
                'TENANT_DB_HOST/USER/PASS doivent être ceux de real_db_apis (ex. 91.216.107.185 / inves2504808), pas le MySQL local Laragon.',
            ],
            'generated_at' => date('c'),
            'error' => 'tenant',
            'database_name' => $hintDb,
            'tenant_host' => $conn['host'],
        ];
    }

    $builders = [
        'stocks' => static fn() => tenantReportBuildStocks($pdo, $from, $to),
        'facturation' => static fn() => tenantReportBuildFacturation($pdo, $from, $to),
        'caisse' => static fn() => tenantReportBuildCaisse($pdo, $from, $to),
        'comptabilite' => static fn() => tenantReportBuildCompta($pdo, $from, $to),
        'clientele' => static fn() => tenantReportBuildClientele($pdo, $from, $to),
        'scolaire' => static fn() => tenantReportBuildGenericModule($pdo, 'scolaire', 'Scolaire', ['t_scolaire_eleve', 't_scolaire_paiement', 't_scolaire_billettage'], $from, $to),
        'hotel' => static fn() => tenantReportBuildGenericModule($pdo, 'hotel', 'Hôtellerie', ['t_apartment_reservation', 't_apartment_period_cloture', 't_apartment_paiement'], $from, $to),
        'salle_fetes' => static fn() => tenantReportBuildGenericModule($pdo, 'salle_fetes', 'Salle de fêtes', ['t_salle_fetes_reservation', 't_salle_fetes_period_cloture'], $from, $to),
        'personnel' => static fn() => tenantReportBuildGenericModule($pdo, 'personnel', 'Personnel & paie', ['tpersonnel', 't_paie', 't_presence'], $from, $to),
        'vehicules' => static fn() => tenantReportBuildGenericModule($pdo, 'vehicules', 'Véhicules', ['tvehicule', 't_vehicule_entretien', 't_vehicule_trajet'], $from, $to),
        'pos_restaurant' => static fn() => tenantReportBuildGenericModule($pdo, 'pos_restaurant', 'POS Restaurant', ['t_pos_commande', 't_pos_table', 'tdepot_vente'], $from, $to),
        'rapports' => static fn() => tenantReportSection('rapports', 'Rapports avancés', [['label' => 'Statut', 'value' => 'Inclus']], [], [], ['Les KPIs détaillés sont dans les sections modules.']),
    ];

    $sections = [];
    $allAlerts = [];
    $allAdvice = [];
    $anomalyFindings = [];
    foreach ($modules as $code) {
        if (!isset($builders[$code])) {
            continue;
        }
        try {
            $sec = $builders[$code]();
            $sections[] = $sec;
            foreach ($sec['alerts'] as $a) {
                $allAlerts[] = '[' . $sec['title'] . '] ' . $a;
            }
            foreach ($sec['advice'] as $a) {
                $allAdvice[] = '[' . $sec['title'] . '] ' . $a;
            }
        } catch (Throwable $e) {
            $sections[] = tenantReportSection($code, $code, [], [], ['Erreur: ' . $e->getMessage()], []);
        }
    }

    // Moteur anomalies / fraudes (caisse, stocks, ventes, compta)
    try {
        require_once __DIR__ . '/tenant_anomalies.php';
        $anomSec = tenantReportBuildAnomalies($pdo, $from, $to);
        $sections[] = $anomSec;
        $anomalyFindings = $anomSec['meta']['findings'] ?? [];
        foreach ($anomSec['alerts'] as $a) {
            $allAlerts[] = '[Anomalies] ' . $a;
        }
        foreach ($anomSec['advice'] as $a) {
            $allAdvice[] = '[Anomalies] ' . $a;
        }
    } catch (Throwable $e) {
        error_log('tenant anomalies: ' . $e->getMessage());
    }

    // Snapshot cache
    try {
        crmEnsureTables($siteDb);
        $siteDb->prepare('INSERT INTO t_crm_report_snapshots (client_id, period_start, period_end, modules_json, metrics_json) VALUES (?,?,?,?,?)')
            ->execute([
                $clientId,
                $from,
                $to,
                json_encode($modules, JSON_UNESCAPED_UNICODE),
                json_encode(['sections' => $sections, 'alerts' => $allAlerts, 'database_name' => crmClientResolvedDatabaseName($client)], JSON_UNESCAPED_UNICODE),
            ]);
    } catch (Throwable $e) {
    }

    return [
        'client' => $client,
        'period' => ['from' => $from, 'to' => $to],
        'modules' => $modules,
        'sections' => $sections,
        'alerts' => array_values(array_unique($allAlerts)),
        'advice' => array_values(array_unique($allAdvice)),
        'findings' => $anomalyFindings,
        'generated_at' => date('c'),
        'database_name' => crmClientResolvedDatabaseName($client),
    ];
}

function tenantReportRenderHtml(array $report, bool $public = false): string
{
    $client = $report['client'] ?? [];
    $name = siteEscape((string)($client['name'] ?? 'Client'));
    $from = siteEscape((string)($report['period']['from'] ?? ''));
    $to = siteEscape((string)($report['period']['to'] ?? ''));
    $gen = siteEscape((string)($report['generated_at'] ?? ''));
    $html = '<div class="rpt-wrap">';
    $html .= '<header class="rpt-head"><div class="rpt-brand">IM-SYSTEM · Suivi consultance</div>';
    $html .= '<h1>Rapport de suivi — ' . $name . '</h1>';
    $html .= '<p>Période du ' . $from . ' au ' . $to . ' · Généré ' . $gen;
    if (!empty($report['database_name'])) {
        $html .= ' · BD ' . siteEscape((string)$report['database_name']);
    }
    $html .= '</p></header>';

    if (!empty($report['error']) && $report['error'] === 'tenant') {
        $html .= '<section class="rpt-sec rpt-alerts"><h2>Connexion BD</h2><ul>';
        foreach ($report['alerts'] ?? [] as $a) {
            $html .= '<li>' . siteEscape((string)$a) . '</li>';
        }
        $html .= '</ul></section>';
        if (!empty($report['advice'])) {
            $html .= '<section class="rpt-sec rpt-advice"><h2>Action</h2><ul>';
            foreach ($report['advice'] as $a) {
                $html .= '<li>' . siteEscape((string)$a) . '</li>';
            }
            $html .= '</ul></section>';
        }
        $html .= '<footer class="rpt-foot">INVESTEE-GROUP · Suivi consultance IM-SYSTEM</footer></div>';
        return $html;
    }

    if (!empty($report['alerts'])) {
        $html .= '<section class="rpt-sec rpt-alerts"><h2>Anomalies & alertes</h2><ul>';
        foreach ($report['alerts'] as $a) {
            $html .= '<li>' . siteEscape((string)$a) . '</li>';
        }
        $html .= '</ul></section>';
    }
    if (!empty($report['advice'])) {
        $html .= '<section class="rpt-sec rpt-advice"><h2>Conseils d\'évolution</h2><ul>';
        foreach ($report['advice'] as $a) {
            $html .= '<li>' . siteEscape((string)$a) . '</li>';
        }
        $html .= '</ul></section>';
    }

    foreach ($report['sections'] ?? [] as $sec) {
        $html .= '<section class="rpt-sec"><h2>' . siteEscape((string)($sec['title'] ?? '')) . '</h2>';
        if (!empty($sec['kpis'])) {
            $html .= '<div class="rpt-kpis">';
            foreach ($sec['kpis'] as $k) {
                $html .= '<div class="rpt-kpi"><span>' . siteEscape((string)($k['label'] ?? '')) . '</span><strong>' . siteEscape((string)($k['value'] ?? '')) . '</strong></div>';
            }
            $html .= '</div>';
        }
        if (!empty($sec['alerts'])) {
            $html .= '<ul class="rpt-mini-alerts">';
            foreach ($sec['alerts'] as $a) {
                $html .= '<li>' . siteEscape((string)$a) . '</li>';
            }
            $html .= '</ul>';
        }
        if (!empty($sec['rows'])) {
            $cols = array_keys($sec['rows'][0]);
            $html .= '<table class="rpt-table"><thead><tr>';
            foreach ($cols as $c) {
                $html .= '<th>' . siteEscape((string)$c) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach (array_slice($sec['rows'], 0, 25) as $row) {
                $html .= '<tr>';
                foreach ($cols as $c) {
                    $html .= '<td>' . siteEscape((string)($row[$c] ?? '')) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
        }
        $html .= '</section>';
    }
    $html .= '<footer class="rpt-foot">INVESTEE-GROUP · Suivi consultance IM-SYSTEM' . ($public ? ' · Document partagé' : '') . '</footer>';
    $html .= '</div>';
    return $html;
}

function tenantReportCss(): string
{
    return <<<CSS
.rpt-wrap{font-family:Georgia,"Times New Roman",serif;color:#1a1a1a;max-width:920px;margin:0 auto;padding:24px}
.rpt-head{border-bottom:2px solid #0d4f3c;padding-bottom:12px;margin-bottom:24px}
.rpt-brand{font-weight:700;letter-spacing:.08em;color:#0d4f3c;font-size:.85rem}
.rpt-head h1{font-size:1.6rem;margin:8px 0 4px}
.rpt-head p{color:#555;margin:0}
.rpt-sec{margin:28px 0;page-break-inside:avoid}
.rpt-sec h2{font-size:1.15rem;color:#0d4f3c;border-bottom:1px solid #d0ddd7;padding-bottom:6px}
.rpt-kpis{display:flex;flex-wrap:wrap;gap:12px;margin:12px 0}
.rpt-kpi{background:#f3f7f5;padding:10px 14px;min-width:120px}
.rpt-kpi span{display:block;font-size:.75rem;color:#666}
.rpt-kpi strong{font-size:1.1rem}
.rpt-table{width:100%;border-collapse:collapse;font-size:.85rem;margin-top:10px}
.rpt-table th,.rpt-table td{border:1px solid #ddd;padding:6px 8px;text-align:left}
.rpt-table th{background:#e8f0ec}
.rpt-alerts{background:#fff5f5;padding:12px 16px;border-left:4px solid #b91c1c}
.rpt-advice{background:#f0fdf4;padding:12px 16px;border-left:4px solid #15803d}
.rpt-mini-alerts{color:#9a3412;font-size:.9rem}
.rpt-foot{margin-top:40px;font-size:.8rem;color:#777;border-top:1px solid #ddd;padding-top:12px}
@media print{.rpt-wrap{padding:0}}
CSS;
}
