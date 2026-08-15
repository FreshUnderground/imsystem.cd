<?php
/**
 * Détection d'anomalies & fraudes (caisse, stocks, ventes, compta).
 * Retourne des findings structurés avec sévérité pour rapports / dashboard.
 */
require_once __DIR__ . '/tenant_reports.php';

/**
 * @return array{
 *   findings:list<array{id:string,domain:string,severity:string,title:string,message:string,advice:?string,evidence:list}>,
 *   summary:array{total:int,critical:int,high:int,medium:int,low:int,by_domain:array},
 *   alerts:list<string>,
 *   advice:list<string>
 * }
 */
function tenantAnomaliesDetect(PDO $pdo, string $from, string $to): array
{
    $findings = [];
    $findings = array_merge($findings, tenantAnomaliesCaisse($pdo, $from, $to));
    $findings = array_merge($findings, tenantAnomaliesStocks($pdo, $from, $to));
    $findings = array_merge($findings, tenantAnomaliesVentes($pdo, $from, $to));
    $findings = array_merge($findings, tenantAnomaliesCompta($pdo, $from, $to));

    usort($findings, static function ($a, $b) {
        $rank = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        $ra = $rank[$a['severity']] ?? 9;
        $rb = $rank[$b['severity']] ?? 9;
        return $ra <=> $rb;
    });

    $summary = [
        'total' => count($findings),
        'critical' => 0,
        'high' => 0,
        'medium' => 0,
        'low' => 0,
        'by_domain' => [],
    ];
    $alerts = [];
    $advice = [];
    foreach ($findings as $f) {
        $sev = (string)($f['severity'] ?? 'low');
        if (isset($summary[$sev])) {
            $summary[$sev]++;
        }
        $dom = (string)($f['domain'] ?? 'autre');
        $summary['by_domain'][$dom] = ($summary['by_domain'][$dom] ?? 0) + 1;
        $prefix = strtoupper($sev) . ' · ' . ucfirst($dom);
        $alerts[] = '[' . $prefix . '] ' . ($f['title'] ?? '') . ' — ' . ($f['message'] ?? '');
        if (!empty($f['advice'])) {
            $advice[] = (string)$f['advice'];
        }
    }

    return [
        'findings' => $findings,
        'summary' => $summary,
        'alerts' => $alerts,
        'advice' => array_values(array_unique($advice)),
    ];
}

/** @return array{id:string,domain:string,severity:string,title:string,message:string,advice:?string,evidence:list} */
function tenantAnomalyFinding(
    string $id,
    string $domain,
    string $severity,
    string $title,
    string $message,
    ?string $advice = null,
    array $evidence = []
): array {
    return compact('id', 'domain', 'severity', 'title', 'message', 'advice', 'evidence');
}

/** @return list<array> */
function tenantAnomaliesCaisse(PDO $pdo, string $from, string $to): array
{
    $out = [];
    $hasCloture = tenantReportTableExists($pdo, 'tcloture');
    $hasCaisse = tenantReportTableExists($pdo, 'tcaisse');
    $hasEntrees = tenantReportTableExists($pdo, 'v_entrees_caisse');
    $hasSorties = tenantReportTableExists($pdo, 'v_sorties_caisse');
    $hasFacture = tenantReportTableExists($pdo, 'tfacure');

    // 1) Écarts de clôture
    if ($hasCloture) {
        $ecarts = tenantReportSafeQuery($pdo,
            "SELECT dateOps, cicursale, devise, montantDu, montantRemis,
                    (montantRemis - montantDu) AS ecart
             FROM tcloture
             WHERE dateOps BETWEEN ? AND ?
               AND (
                 ABS(montantRemis - montantDu) > 5
                 OR (ABS(montantDu) > 0 AND ABS(montantRemis - montantDu) / ABS(montantDu) > 0.02)
               )
             ORDER BY ABS(montantRemis - montantDu) DESC
             LIMIT 20",
            [$from, $to]
        );
        if ($ecarts !== []) {
            $maxEcart = max(array_map(static fn($r) => abs((float)($r['ecart'] ?? 0)), $ecarts));
            $sev = $maxEcart > 100 || count($ecarts) >= 3 ? 'critical' : 'high';
            $out[] = tenantAnomalyFinding(
                'caisse_ecarts_cloture',
                'caisse',
                $sev,
                'Écarts de clôture de caisse',
                count($ecarts) . ' clôture(s) avec écart significatif (> 2 % ou > 5). Max |écart| = ' . number_format($maxEcart, 2) . '.',
                'Recouper remis vs attendu, contrôler les caissiers concernés et exiger justification écrite.',
                array_map(static fn($r) => [
                    'date' => $r['dateOps'] ?? '',
                    'site' => $r['cicursale'] ?? '',
                    'devise' => $r['devise'] ?? '',
                    'du' => (float)($r['montantDu'] ?? 0),
                    'remis' => (float)($r['montantRemis'] ?? 0),
                    'ecart' => (float)($r['ecart'] ?? 0),
                ], $ecarts)
            );
        }

        $nbClotures = (int)tenantReportSafeScalar($pdo,
            "SELECT COUNT(*) FROM tcloture WHERE dateOps BETWEEN ? AND ?",
            [$from, $to], 0);
        $joursVente = 0;
        if ($hasFacture) {
            $joursVente = (int)tenantReportSafeScalar($pdo,
                "SELECT COUNT(DISTINCT DATE(COALESCE(dateOps, date_))) FROM tfacure
                 WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
                [$from, $to], 0);
        }
        if ($joursVente >= 5 && $nbClotures === 0) {
            $out[] = tenantAnomalyFinding(
                'caisse_sans_cloture',
                'caisse',
                'high',
                'Aucune clôture malgré des ventes',
                $joursVente . ' jour(s) de vente sans aucune clôture enregistrée.',
                'Imposer une clôture quotidienne obligatoire par point de vente.'
            );
        } elseif ($joursVente >= 7 && $nbClotures > 0 && $nbClotures < ($joursVente * 0.4)) {
            $out[] = tenantAnomalyFinding(
                'caisse_clotures_rares',
                'caisse',
                'medium',
                'Clôtures trop rares',
                $nbClotures . ' clôture(s) pour ' . $joursVente . ' jour(s) d\'activité — discipline insuffisante.',
                'Mettre un contrôle de clôture en fin de journée (checklist caissier).'
            );
        }
    }

    // 2) Sorties vs entrées (tcaisse)
    $entree = 0.0;
    $sortie = 0.0;
    if ($hasCaisse) {
        $entree = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='ENTREE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
        $sortie = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);

        if ($entree > 0 && $sortie > $entree * 1.3) {
            $out[] = tenantAnomalyFinding(
                'caisse_sorties_excessives',
                'caisse',
                $sortie > $entree * 2 ? 'critical' : 'high',
                'Sorties de caisse excessives',
                'Sorties ' . number_format($sortie, 2) . ' vs entrées ' . number_format($entree, 2)
                    . ' (' . round(100 * $sortie / max(1, $entree), 0) . '%).',
                'Valider chaque sortie importante et plafonner les dépenses hors budget.'
            );
        }

        // Sorties sans libellé / motif
        $sansLib = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    COALESCE(montant,0) AS montant,
                    COALESCE(cicursale,'') AS site
             FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
               AND TRIM(COALESCE(libelle, motif, description, '')) = ''
               AND COALESCE(montant,0) > 50
             ORDER BY montant DESC LIMIT 15",
            [$from, $to]
        );
        if (count($sansLib) >= 3) {
            $totalSans = array_sum(array_map(static fn($r) => (float)$r['montant'], $sansLib));
            $out[] = tenantAnomalyFinding(
                'caisse_sorties_sans_motif',
                'caisse',
                'high',
                'Sorties sans justification',
                count($sansLib) . ' sortie(s) > 50 sans libellé/motif (total ' . number_format($totalSans, 2) . ').',
                'Interdire les sorties sans motif obligatoire dans l\'app.',
                $sansLib
            );
        }

        // Gros montants ronds suspects (multiples de 100k)
        $ronds = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    COALESCE(montant,0) AS montant,
                    COALESCE(libelle, motif, description, '') AS libelle,
                    COALESCE(cicursale,'') AS site
             FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
               AND COALESCE(montant,0) >= 100000
               AND MOD(ROUND(COALESCE(montant,0)), 100000) = 0
             ORDER BY montant DESC LIMIT 10",
            [$from, $to]
        );
        if ($ronds !== []) {
            $out[] = tenantAnomalyFinding(
                'caisse_montants_ronds',
                'caisse',
                'medium',
                'Gros montants ronds suspects',
                count($ronds) . ' sortie(s) ≥ 100 000 en montant « rond » — à vérifier.',
                'Exiger pièce justificative (facture/reçu) pour chaque sortie ≥ seuil.',
                $ronds
            );
        }

        // Opérations nocturnes (22h–5h) si horodatage disponible
        $nuit = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    TIME(COALESCE(date_operation, dateOps, date_)) AS heure,
                    UPPER(TYPE_OPERATION) AS sens,
                    COALESCE(montant,0) AS montant,
                    COALESCE(cicursale,'') AS site
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
               AND (
                 HOUR(COALESCE(date_operation, dateOps, date_)) >= 22
                 OR HOUR(COALESCE(date_operation, dateOps, date_)) < 5
               )
             ORDER BY COALESCE(date_operation, dateOps, date_) DESC
             LIMIT 20",
            [$from, $to]
        );
        if (count($nuit) >= 5) {
            $out[] = tenantAnomalyFinding(
                'caisse_ops_nuit',
                'caisse',
                'medium',
                'Opérations de caisse hors horaires',
                count($nuit) . ' opération(s) entre 22h et 5h — risque de manipulation.',
                'Restreindre les droits hors horaires ou exiger double validation.',
                array_slice($nuit, 0, 10)
            );
        }

        // Doublons : même montant + même jour + même sens (≥ 3)
        $doublons = tenantReportSafeQuery($pdo,
            "SELECT DATE(COALESCE(date_operation, dateOps, date_)) AS jour,
                    UPPER(TYPE_OPERATION) AS sens,
                    ROUND(COALESCE(montant,0), 2) AS montant,
                    COUNT(*) AS nb
             FROM tcaisse
             WHERE DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?
               AND COALESCE(montant,0) > 20
             GROUP BY DATE(COALESCE(date_operation, dateOps, date_)), UPPER(TYPE_OPERATION), ROUND(COALESCE(montant,0), 2)
             HAVING COUNT(*) >= 4
             ORDER BY nb DESC LIMIT 10",
            [$from, $to]
        );
        if ($doublons !== []) {
            $out[] = tenantAnomalyFinding(
                'caisse_doublons',
                'caisse',
                'high',
                'Mouvements caisse en doublon',
                count($doublons) . ' groupe(s) avec ≥ 4 opérations identiques (jour/sens/montant).',
                'Contrôler saisies multiples / copies frauduleuses dans le journal caisse.',
                $doublons
            );
        }
    }

    // 3) Origines déséquilibrées (vues unifiées)
    if ($hasEntrees || $hasSorties) {
        $byOrigine = tenantReportCaisseByOrigine($pdo, $from, $to);
        $sumIn = array_sum(array_map(static fn($r) => (float)$r['montant'], $byOrigine['entrees']));
        $sumOut = array_sum(array_map(static fn($r) => (float)$r['montant'], $byOrigine['sorties']));
        foreach ($byOrigine['sorties'] as $r) {
            $m = (float)($r['montant'] ?? 0);
            $orig = (string)($r['origine'] ?? 'autre');
            if ($sumOut > 0 && $m / $sumOut >= 0.6 && $m > 1000) {
                $out[] = tenantAnomalyFinding(
                    'caisse_origine_sortie_dominante',
                    'caisse',
                    'medium',
                    'Origine de sorties dominante',
                    '« ' . $orig . ' » représente ' . round(100 * $m / $sumOut) . '% des sorties ('
                        . number_format($m, 2) . ').',
                    'Auditer les justifications de cette origine module.'
                );
            }
        }
        if ($sumIn > 0 && $sumOut > $sumIn * 1.5) {
            $out[] = tenantAnomalyFinding(
                'caisse_origine_desequilibre',
                'caisse',
                'high',
                'Déséquilibre entrées / sorties (origines)',
                'Sorties vues unifiées ' . number_format($sumOut, 2) . ' > 150 % des entrées '
                    . number_format($sumIn, 2) . '.',
                'Rapprocher chaque origine avec les modules source (facturation, besoins, livre_caisse).'
            );
        }
        // livre_caisse / besoins sorties élevées vs facturation
        $mapOut = [];
        foreach ($byOrigine['sorties'] as $r) {
            $mapOut[strtolower((string)$r['origine'])] = (float)$r['montant'];
        }
        $livre = ($mapOut['livre_caisse'] ?? 0) + ($mapOut['besoins'] ?? 0) + ($mapOut['ordres_approv'] ?? 0);
        if ($sumIn > 0 && $livre > $sumIn * 0.8 && $livre > 500) {
            $out[] = tenantAnomalyFinding(
                'caisse_sorties_manuelles',
                'caisse',
                'high',
                'Sorties manuelles élevées',
                'livre_caisse / besoins ≈ ' . number_format($livre, 2)
                    . ' (≥ 80 % des entrées) — risque de fuites hors cycle ventes.',
                'Exiger validation hiérarchique pour sorties livre de caisse / besoins.'
            );
        }
    }

    return $out;
}

/** @return list<array> */
function tenantAnomaliesStocks(PDO $pdo, string $from, string $to): array
{
    $out = [];
    $hasPerdu = tenantReportTableExists($pdo, 'tperdu');
    $hasProduit = tenantReportTableExists($pdo, 'tproduit');
    $hasMvt = tenantReportTableExists($pdo, 't_mouvements_stock');
    $hasFacture = tenantReportTableExists($pdo, 'tfacure');

    if ($hasPerdu) {
        $vols = tenantReportSafeQuery($pdo,
            "SELECT COALESCE(designation, produit, '') AS produit,
                    COALESCE(qte_,0) AS qte,
                    COALESCE(motif, type_perte, raison, '') AS motif,
                    DATE(COALESCE(dateOps, date_)) AS jour,
                    COALESCE(cicursale,'') AS site
             FROM tperdu
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
               AND (
                 LOWER(COALESCE(motif,'')) LIKE '%vol%'
                 OR LOWER(COALESCE(type_perte,'')) LIKE '%vol%'
                 OR LOWER(COALESCE(observation,'')) LIKE '%vol%'
                 OR LOWER(COALESCE(raison,'')) LIKE '%vol%'
                 OR LOWER(COALESCE(motif,'')) LIKE '%fraude%'
                 OR LOWER(COALESCE(motif,'')) LIKE '%detourn%'
               )
             ORDER BY qte_ DESC LIMIT 20",
            [$from, $to]
        );
        if ($vols !== []) {
            $qte = array_sum(array_map(static fn($r) => (float)$r['qte'], $vols));
            $out[] = tenantAnomalyFinding(
                'stock_vols',
                'stocks',
                $qte >= 20 ? 'critical' : 'high',
                'Vols / détournements signalés',
                count($vols) . ' ligne(s) « vol/fraude » — ' . number_format($qte, 2) . ' unité(s).',
                'Inventaire surprise, contrôle d\'accès dépôt, caméras, sanctions + procédure.',
                $vols
            );
        }

        $pertes = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte_),0) FROM tperdu WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
        $ventesQte = 0.0;
        if ($hasFacture) {
            $ventesQte = (float)tenantReportSafeScalar($pdo,
                "SELECT COALESCE(SUM(qte),0) FROM tfacure WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
                [$from, $to], 0);
        }
        if ($pertes > 0 && $ventesQte > 0 && $pertes / $ventesQte > 0.05) {
            $out[] = tenantAnomalyFinding(
                'stock_pertes_elevees',
                'stocks',
                'high',
                'Pertes stock élevées vs ventes',
                'Pertes = ' . number_format($pertes, 2) . ' vs ventes qté ' . number_format($ventesQte, 2)
                    . ' (' . round(100 * $pertes / $ventesQte, 1) . '%).',
                'Analyser causes (casse, péremption, vol) et plafonner les pertes déclarées.'
            );
        } elseif ($pertes > 50) {
            $out[] = tenantAnomalyFinding(
                'stock_pertes_volume',
                'stocks',
                'medium',
                'Volume de pertes important',
                number_format($pertes, 2) . ' unités perdues sur la période.',
                'Revue hebdomadaire des motifs de perte avec le magasinier.'
            );
        }
    }

    if ($hasProduit) {
        $neg = (int)tenantReportSafeScalar($pdo,
            "SELECT COUNT(*) FROM tproduit WHERE COALESCE(stock,0) < 0",
            [], 0);
        if ($neg > 0) {
            $out[] = tenantAnomalyFinding(
                'stock_negatif',
                'stocks',
                'critical',
                'Stocks négatifs',
                $neg . ' produit(s) avec stock < 0 — incohérence / ventes hors stock.',
                'Corriger les mouvements, bloquer les ventes sans stock et inventaire physique.'
            );
        }
    }

    if ($hasMvt) {
        $moves = (int)tenantReportSafeScalar($pdo,
            "SELECT COUNT(*) FROM t_mouvements_stock WHERE DATE(date_mouvement) BETWEEN ? AND ?",
            [$from, $to], 0);
        $sorties = (int)tenantReportSafeScalar($pdo,
            "SELECT COUNT(*) FROM t_mouvements_stock
             WHERE DATE(date_mouvement) BETWEEN ? AND ?
               AND UPPER(type_mouvement) LIKE '%SORTIE%'",
            [$from, $to], 0);
        if ($moves >= 20 && $sorties / max(1, $moves) > 0.75) {
            $out[] = tenantAnomalyFinding(
                'stock_sorties_dominantes',
                'stocks',
                'medium',
                'Sorties stock dominantes',
                round(100 * $sorties / max(1, $moves)) . '% des mouvements sont des sorties.',
                'Croiser sorties avec facturation / transferts pour détecter fuites.'
            );
        }
    }

    return $out;
}

/** @return list<array> */
function tenantAnomaliesVentes(PDO $pdo, string $from, string $to): array
{
    $out = [];
    if (!tenantReportTableExists($pdo, 'tfacure')) {
        return $out;
    }

    $days = max(1, (int)((strtotime($to) - strtotime($from)) / 86400) + 1);
    $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
    $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));

    $ca = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$from, $to], 0);
    $caPrev = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$prevFrom, $prevTo], 0);

    if ($caPrev > 0) {
        $growth = 100 * ($ca - $caPrev) / $caPrev;
        if ($growth <= -40) {
            $out[] = tenantAnomalyFinding(
                'ventes_chute_forte',
                'ventes',
                'critical',
                'Chute brutale du CA',
                'CA ' . number_format($ca, 2) . ' vs préc. ' . number_format($caPrev, 2)
                    . ' (' . round($growth, 1) . '%).',
                'Vérifier fermetures, pannes app, annulations massives ou sous-facturation.'
            );
        } elseif ($growth <= -20) {
            $out[] = tenantAnomalyFinding(
                'ventes_chute',
                'ventes',
                'high',
                'Baisse significative du CA',
                'Tendance ' . round($growth, 1) . '% vs période comparable.',
                'Analyser top produits et points de vente en baisse.'
            );
        }
    }

    $daily = tenantReportSafeQuery($pdo,
        "SELECT DATE(COALESCE(dateOps, date_)) AS jour,
                COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) AS ca,
                COUNT(DISTINCT codeOps) AS tickets
         FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
         GROUP BY DATE(COALESCE(dateOps, date_))
         ORDER BY jour ASC",
        [$from, $to]
    );
    if (count($daily) >= 5) {
        $cas = array_map(static fn($r) => (float)$r['ca'], $daily);
        $avg = array_sum($cas) / count($cas);
        $var = 0.0;
        foreach ($cas as $v) {
            $var += ($v - $avg) ** 2;
        }
        $std = sqrt($var / count($cas));
        $pics = [];
        $creux = [];
        foreach ($daily as $d) {
            $c = (float)$d['ca'];
            if ($std > 0 && $c > $avg + 2.5 * $std && $c > $avg * 2) {
                $pics[] = $d;
            }
            if ($avg > 0 && $c < $avg * 0.15 && $c >= 0) {
                $creux[] = $d;
            }
        }
        if ($pics !== []) {
            $out[] = tenantAnomalyFinding(
                'ventes_pics',
                'ventes',
                'medium',
                'Pics de vente inhabituels',
                count($pics) . ' journée(s) hors norme (possible doublon / fausse facture).',
                'Contrôler les tickets de ces jours (annulations, doublons codeOps).',
                $pics
            );
        }
        if (count($creux) >= 2 && $avg > 100) {
            $out[] = tenantAnomalyFinding(
                'ventes_creux',
                'ventes',
                'low',
                'Journées très faibles',
                count($creux) . ' journée(s) < 15 % de la moyenne.',
                'Vérifier absences caissiers / fermetures non déclarées.'
            );
        }
    }

    // Tickets à montant 0 ou négatif
    $zero = (int)tenantReportSafeScalar($pdo,
        "SELECT COUNT(DISTINCT codeOps) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?
           AND (qte * pu - COALESCE(reduction,0)) <= 0",
        [$from, $to], 0);
    if ($zero >= 5) {
        $out[] = tenantAnomalyFinding(
            'ventes_tickets_zero',
            'ventes',
            'medium',
            'Tickets à montant nul / négatif',
            $zero . ' ticket(s) avec ligne ≤ 0 — risque d\'annulation déguisée ou erreur.',
            'Auditer les codeOps concernés et les droits de réduction.'
        );
    }

    // Réductions élevées
    $caBrut = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(qte * pu),0) FROM tfacure WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$from, $to], 0);
    $reductions = (float)tenantReportSafeScalar($pdo,
        "SELECT COALESCE(SUM(COALESCE(reduction,0)),0) FROM tfacure
         WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
        [$from, $to], 0);
    if ($caBrut > 0 && $reductions / $caBrut > 0.15) {
        $out[] = tenantAnomalyFinding(
            'ventes_reductions',
            'ventes',
            'high',
            'Réductions anormalement élevées',
            'Remises = ' . round(100 * $reductions / $caBrut, 1) . '% du CA brut.',
            'Limiter les droits de remise et journaliser les exceptions.'
        );
    }

    return $out;
}

/** @return list<array> */
function tenantAnomaliesCompta(PDO $pdo, string $from, string $to): array
{
    $out = [];
    $ca = 0.0;
    if (tenantReportTableExists($pdo, 'tfacure')) {
        $ca = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(qte * pu - COALESCE(reduction,0)),0) FROM tfacure
             WHERE DATE(COALESCE(dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }
    $depenses = 0.0;
    if (tenantReportTableExists($pdo, 'tcaisse')) {
        $depenses = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(montant),0) FROM tcaisse
             WHERE UPPER(TYPE_OPERATION)='SORTIE'
               AND DATE(COALESCE(date_operation, dateOps, date_)) BETWEEN ? AND ?",
            [$from, $to], 0);
    } elseif (tenantReportTableExists($pdo, 'v_sorties_caisse')) {
        $depenses = (float)tenantReportSafeScalar($pdo,
            "SELECT COALESCE(SUM(Montant),0) FROM v_sorties_caisse
             WHERE DATE(COALESCE(Date_ordre, Date_action)) BETWEEN ? AND ?",
            [$from, $to], 0);
    }

    if ($ca > 0 && $depenses > $ca * 1.2) {
        $out[] = tenantAnomalyFinding(
            'compta_depenses_gt_ca',
            'compta',
            'critical',
            'Dépenses > chiffre d\'affaires',
            'Dépenses ' . number_format($depenses, 2) . ' vs CA ' . number_format($ca, 2) . '.',
            'Gel des sorties non essentielles + revue budget / trésorerie.'
        );
    } elseif ($ca > 0 && $depenses > $ca * 0.7) {
        $out[] = tenantAnomalyFinding(
            'compta_depenses_elevees',
            'compta',
            'medium',
            'Ratio dépenses / CA élevé',
            'Dépenses = ' . round(100 * $depenses / $ca, 1) . '% du CA.',
            'Identifier les postes de coût anormaux et négocier les fournisseurs.'
        );
    }

    $benefice = $ca - $depenses;
    if ($ca > 100 && $benefice < 0) {
        $out[] = tenantAnomalyFinding(
            'compta_resultat_negatif',
            'compta',
            'high',
            'Résultat opérationnel négatif',
            'CA − sorties = ' . number_format($benefice, 2) . '.',
            'Plan d\'action : réduire sorties, relancer ventes, contrôler vols/fuites.'
        );
    }

    return $out;
}

/**
 * Section rapport dédiée anomalies.
 * @return array
 */
function tenantReportBuildAnomalies(PDO $pdo, string $from, string $to): array
{
    $det = tenantAnomaliesDetect($pdo, $from, $to);
    $s = $det['summary'];
    $rows = [];
    foreach ($det['findings'] as $f) {
        $rows[] = [
            'Sévérité' => strtoupper((string)$f['severity']),
            'Domaine' => (string)$f['domain'],
            'Titre' => (string)$f['title'],
            'Détail' => (string)$f['message'],
        ];
    }
    $alerts = array_map(static fn($f) => '[' . strtoupper($f['severity']) . '] ' . $f['title'] . ' — ' . $f['message'], $det['findings']);
    return tenantReportSection(
        'anomalies',
        'Anomalies & fraudes détectées',
        [
            ['label' => 'Total', 'value' => $s['total']],
            ['label' => 'Critiques', 'value' => $s['critical']],
            ['label' => 'Élevées', 'value' => $s['high']],
            ['label' => 'Moyennes', 'value' => $s['medium']],
            ['label' => 'Faibles', 'value' => $s['low']],
        ],
        $rows,
        $alerts,
        $det['advice'],
        ['findings' => $det['findings'], 'summary' => $s]
    );
}

/**
 * Synthèse anomalies depuis API analytical + smart advisor (mode sans PDO).
 * @return array{findings:list,summary:array,alerts:list<string>,advice:list<string>}
 */
function tenantAnomaliesFromApi(?array $apiDash, ?array $apiAdvisor): array
{
    $findings = [];
    if (is_array($apiDash)) {
        $stock = is_array($apiDash['stock'] ?? null) ? $apiDash['stock'] : [];
        $out = (int)($stock['out_of_stock'] ?? 0);
        $low = (int)($stock['low_stock'] ?? 0);
        $slow = (int)($stock['slow_moving'] ?? 0);
        if ($out > 0) {
            $findings[] = tenantAnomalyFinding(
                'api_ruptures',
                'stocks',
                $out >= 10 ? 'high' : 'medium',
                'Ruptures de stock',
                $out . ' produit(s) en rupture.',
                'Prioriser le réapprovisionnement des articles à forte rotation.'
            );
        }
        if ($low > 0) {
            $findings[] = tenantAnomalyFinding(
                'api_stock_bas',
                'stocks',
                'low',
                'Stock bas',
                $low . ' produit(s) sous seuil.',
                'Planifier réappro avant rupture.'
            );
        }
        if ($slow > 5) {
            $findings[] = tenantAnomalyFinding(
                'api_dormants',
                'stocks',
                'low',
                'Stock dormant',
                $slow . ' produit(s) sans vente sur la période.',
                'Promotions / liquidation pour libérer la trésorerie.'
            );
        }
        $cmp = is_array($apiDash['comparison'] ?? null) ? $apiDash['comparison'] : [];
        if (isset($cmp['revenue_growth'])) {
            $g = (float)$cmp['revenue_growth'];
            if ($g <= -40) {
                $findings[] = tenantAnomalyFinding(
                    'api_chute_ca',
                    'ventes',
                    'critical',
                    'Chute brutale du CA',
                    'Tendance ' . round($g, 1) . '% vs période précédente.',
                    'Vérifier annulations, sous-facturation ou panne de caisse.'
                );
            } elseif ($g <= -20) {
                $findings[] = tenantAnomalyFinding(
                    'api_baisse_ca',
                    'ventes',
                    'high',
                    'Baisse significative du CA',
                    'Tendance ' . round($g, 1) . '%.',
                    'Analyser les points de vente et top produits en baisse.'
                );
            }
        }
        $fin = is_array($apiDash['finances'] ?? null) ? $apiDash['finances'] : [];
        $sales = is_array($apiDash['sales'] ?? null) ? $apiDash['sales'] : [];
        $ca = (float)($sales['total_revenue'] ?? $sales['revenue'] ?? 0);
        $exp = (float)($fin['total_expenses'] ?? $fin['expenses'] ?? 0);
        $profit = isset($fin['profit']) ? (float)$fin['profit'] : ($ca - $exp);
        if ($ca > 0 && $exp > $ca * 1.2) {
            $findings[] = tenantAnomalyFinding(
                'api_depenses_gt_ca',
                'compta',
                'critical',
                'Dépenses > CA',
                'Dépenses ' . number_format($exp, 2) . ' vs CA ' . number_format($ca, 2) . '.',
                'Gel des sorties non essentielles.'
            );
        } elseif ($profit < 0 && $ca > 0) {
            $findings[] = tenantAnomalyFinding(
                'api_perte',
                'compta',
                'high',
                'Résultat négatif',
                'Bénéfice estimé ' . number_format($profit, 2) . '.',
                'Réduire sorties et contrôler fuites caisse/stock.'
            );
        }
        // Pics CA journaliers
        $trend = is_array($apiDash['sales_trend'] ?? null) ? $apiDash['sales_trend'] : [];
        if (count($trend) >= 5) {
            $cas = array_map(static fn($r) => (float)($r['revenue'] ?? 0), $trend);
            $avg = array_sum($cas) / count($cas);
            $pics = 0;
            foreach ($cas as $c) {
                if ($avg > 0 && $c > $avg * 2.5) {
                    $pics++;
                }
            }
            if ($pics > 0) {
                $findings[] = tenantAnomalyFinding(
                    'api_pics_vente',
                    'ventes',
                    'medium',
                    'Pics de vente inhabituels',
                    $pics . ' journée(s) > 2,5× la moyenne — vérifier doublons / fausses factures.'
                );
            }
        }
    }

    if (is_array($apiAdvisor)) {
        $recs = $apiAdvisor['recommendations'] ?? $apiAdvisor['items'] ?? $apiAdvisor;
        if (is_array($recs)) {
            foreach ($recs as $i => $rec) {
                if (!is_array($rec)) {
                    continue;
                }
                $prio = strtolower((string)($rec['priority'] ?? $rec['severity'] ?? 'info'));
                $title = (string)($rec['title'] ?? $rec['message'] ?? 'Alerte conseiller');
                $msg = (string)($rec['description'] ?? $rec['message'] ?? $title);
                $cat = strtolower((string)($rec['category'] ?? $rec['type'] ?? 'conseil'));
                $isAlert = in_array($prio, ['critical', 'high', 'urgent', 'warning', 'danger'], true)
                    || preg_match('/vol|fraude|écart|ecart|anomal|risque|perte|chute|rupture|suspect/i', $title . ' ' . $msg);
                if (!$isAlert) {
                    continue;
                }
                $sev = 'medium';
                if (in_array($prio, ['critical', 'urgent', 'danger'], true)) {
                    $sev = 'critical';
                } elseif (in_array($prio, ['high', 'warning'], true)) {
                    $sev = 'high';
                }
                $domain = 'ventes';
                if (preg_match('/stock|vol|invent/i', $cat . $title . $msg)) {
                    $domain = 'stocks';
                } elseif (preg_match('/caisse|cash|cl[oô]ture|sortie|entr[eé]e/i', $cat . $title . $msg)) {
                    $domain = 'caisse';
                } elseif (preg_match('/financ|d[eé]pense|profit|b[eé]n[eé]f/i', $cat . $title . $msg)) {
                    $domain = 'compta';
                }
                $findings[] = tenantAnomalyFinding(
                    'advisor_' . $i,
                    $domain,
                    $sev,
                    $title,
                    $msg,
                    null
                );
            }
        }
    }

    $summary = [
        'total' => count($findings),
        'critical' => 0,
        'high' => 0,
        'medium' => 0,
        'low' => 0,
        'by_domain' => [],
    ];
    $alerts = [];
    $advice = [];
    foreach ($findings as $f) {
        $sev = (string)$f['severity'];
        if (isset($summary[$sev])) {
            $summary[$sev]++;
        }
        $dom = (string)$f['domain'];
        $summary['by_domain'][$dom] = ($summary['by_domain'][$dom] ?? 0) + 1;
        $alerts[] = '[' . strtoupper($sev) . ' · ' . ucfirst($dom) . '] ' . $f['title'] . ' — ' . $f['message'];
        if (!empty($f['advice'])) {
            $advice[] = (string)$f['advice'];
        }
    }

    return [
        'findings' => $findings,
        'summary' => $summary,
        'alerts' => $alerts,
        'advice' => array_values(array_unique($advice)),
    ];
}
