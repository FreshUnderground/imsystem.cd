<?php
/**
 * Export PDF (FPDF vendored) + rendu contrat.
 */
require_once __DIR__ . '/site_helper.php';

function pdfFpdfPath(): string
{
    return dirname(__DIR__) . '/vendor/fpdf/fpdf.php';
}

function pdfToLatin1(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    return $converted !== false ? $converted : $text;
}

function pdfEnsureFpdfLoaded(): void
{
    $path = pdfFpdfPath();
    if (!is_readable($path)) {
        throw new RuntimeException('FPDF manquant dans vendor/fpdf/.');
    }
    $fontDir = dirname($path) . DIRECTORY_SEPARATOR . 'font' . DIRECTORY_SEPARATOR;
    if (!is_dir($fontDir) || !is_readable($fontDir . 'helvetica.json')) {
        throw new RuntimeException('Polices FPDF 1.9 manquantes (vendor/fpdf/font/*.json).');
    }
    if (!defined('FPDF_FONTPATH')) {
        define('FPDF_FONTPATH', $fontDir);
    }
    require_once $path;
}

/**
 * @param list<string> $lines
 */
function pdfOutputLines(string $title, array $lines, string $filename = 'document.pdf'): void
{
    try {
        pdfEnsureFpdfLoaded();
    } catch (Throwable $e) {
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code(500);
        echo $e->getMessage();
        exit;
    }
    $pdf = new FPDF();
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->MultiCell(0, 8, pdfToLatin1($title));
    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', '', 10);
    foreach ($lines as $line) {
        if ($line === '---PAGE---') {
            $pdf->AddPage();
            continue;
        }
        if (str_starts_with($line, '## ')) {
            $pdf->Ln(3);
            $pdf->SetFont('Helvetica', 'B', 12);
            $pdf->MultiCell(0, 7, pdfToLatin1(substr($line, 3)));
            $pdf->SetFont('Helvetica', '', 10);
            continue;
        }
        $pdf->MultiCell(0, 5, pdfToLatin1($line));
    }
    $pdf->Output('D', $filename);
    exit;
}

function pdfReportToLines(array $report): array
{
    $client = $report['client'] ?? [];
    $lines = [];
    $lines[] = 'IM-SYSTEM / INVESTEE-GROUP';
    $lines[] = 'Rapport de suivi — ' . (string)($client['name'] ?? 'Client');
    $lines[] = 'Periode : ' . ($report['period']['from'] ?? '') . ' -> ' . ($report['period']['to'] ?? '');
    $lines[] = 'Genere : ' . ($report['generated_at'] ?? '');
    $lines[] = '';
    if (!empty($report['alerts'])) {
        $lines[] = '## Anomalies & alertes';
        foreach ($report['alerts'] as $a) {
            $lines[] = '- ' . (string)$a;
        }
        $lines[] = '';
    }
    if (!empty($report['advice'])) {
        $lines[] = '## Conseils d\'evolution';
        foreach ($report['advice'] as $a) {
            $lines[] = '- ' . (string)$a;
        }
        $lines[] = '';
    }
    foreach ($report['sections'] ?? [] as $sec) {
        $lines[] = '## ' . (string)($sec['title'] ?? '');
        foreach ($sec['kpis'] ?? [] as $k) {
            $lines[] = ($k['label'] ?? '') . ' : ' . ($k['value'] ?? '');
        }
        foreach ($sec['alerts'] ?? [] as $a) {
            $lines[] = '! ' . (string)$a;
        }
        if (!empty($sec['rows'])) {
            $cols = array_keys($sec['rows'][0]);
            $lines[] = implode(' | ', $cols);
            foreach (array_slice($sec['rows'], 0, 20) as $row) {
                $vals = [];
                foreach ($cols as $c) {
                    $vals[] = (string)($row[$c] ?? '');
                }
                $lines[] = implode(' | ', $vals);
            }
        }
        $lines[] = '';
    }
    $lines[] = '---';
    $lines[] = 'Document confidentiel — suivi consultance IM-SYSTEM';
    return $lines;
}

function pdfExportReport(array $report, string $filename = 'rapport-imsystem.pdf'): void
{
    pdfOutputLines(
        'Rapport IM-SYSTEM — ' . (string)(($report['client']['name'] ?? 'Client')),
        pdfReportToLines($report),
        $filename
    );
}

function pdfContractLines(array $contract, array $client): array
{
    $clauses = json_decode((string)($contract['clauses_json'] ?? '{}'), true) ?: [];
    $lines = [];
    $lines[] = 'IM-SYSTEM — CONTRAT DE SUIVI (CONSULTANCE)';
    $lines[] = 'Reference : ' . ($contract['ref'] ?? '');
    $lines[] = 'Client : ' . ($client['name'] ?? '');
    $lines[] = 'Contact : ' . ($client['contact_name'] ?? '') . ' / ' . ($client['email'] ?? '') . ' / ' . ($client['phone'] ?? '');
    $lines[] = 'Periode : ' . ($contract['date_debut'] ?? '') . ' -> ' . ($contract['date_fin'] ?? '');
    $lines[] = 'Montant : ' . number_format((float)($contract['montant'] ?? 0), 2) . ' ' . ($clauses['devise'] ?? 'USD');
    $lines[] = 'Statut : ' . ($contract['statut'] ?? '');
    $lines[] = '';
    $lines[] = '## Objet';
    $lines[] = (string)($clauses['objet'] ?? 'Accompagnement et suivi consultance de la plateforme IM-SYSTEM.');
    $lines[] = '';
    $lines[] = '## Perimetre modules suivis';
    $mods = $clauses['modules'] ?? [];
    if (is_array($mods) && $mods) {
        foreach ($mods as $m) {
            $lines[] = '- ' . (string)$m;
        }
    } else {
        $lines[] = '- Modules actifs de la licence client';
    }
    $lines[] = '';
    $lines[] = '## SLA & tickets';
    $lines[] = (string)($clauses['sla'] ?? 'Tickets de suivi traites sous 72h ouvrables. Corrections prioritaires sous 48h.');
    $lines[] = '';
    $lines[] = '## Engagements';
    $lines[] = (string)($clauses['engagements'] ?? "INVESTEE-GROUP assure le suivi, les rapports periodiques, l'analyse des anomalies et les conseils d'evolution.");
    $lines[] = '';
    $lines[] = '## Signature';
    $lines[] = 'Fait a Butembo, le ' . date('d/m/Y');
    $lines[] = '';
    $lines[] = 'Pour INVESTEE-GROUP                    Pour le client';
    $lines[] = '________________________              ________________________';
    return $lines;
}

function pdfExportContract(array $contract, array $client, string $filename = 'contrat-suivi.pdf'): void
{
    pdfOutputLines('Contrat de suivi IM-SYSTEM', pdfContractLines($contract, $client), $filename);
}

/**
 * Reçu de caisse bureau INVESTEE (PDF téléchargeable).
 */
function pdfExportCaisseReceipt(array $mvt): void
{
    $sensLabel = (($mvt['sens'] ?? '') === 'SORTIE') ? 'Decaissement' : 'Encaissement';
    $actName = (string)($mvt['activity_name'] ?? '');
    if (!empty($mvt['is_autre']) && trim((string)($mvt['activity_autre'] ?? '')) !== '') {
        $act = 'Autre — ' . trim((string)$mvt['activity_autre']);
    } else {
        $act = $actName !== '' ? $actName : (string)($mvt['activity_autre'] ?? '—');
    }
    $modes = [
        'especes' => 'Especes',
        'mobile_money' => 'Mobile money',
        'virement' => 'Virement',
        'cheque' => 'Cheque',
        'autre' => 'Autre',
    ];
    $mode = $modes[$mvt['mode_paiement'] ?? ''] ?? (string)($mvt['mode_paiement'] ?? '');
    $filename = 'recu-' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)($mvt['receipt_no'] ?? 'caisse')) . '.pdf';
    $lines = [
        'INVESTEE-GROUP / IM-SYSTEM',
        'Butembo — Republique Democratique du Congo',
        '',
        '## RECU DE CAISSE',
        'Numero : ' . (string)($mvt['receipt_no'] ?? ''),
        'Date : ' . (string)($mvt['date_ops'] ?? ''),
        'Type : ' . $sensLabel,
        '',
        'Tiers : ' . (string)($mvt['tiers'] ?? '—'),
        'Activite : ' . $act,
        'Libelle : ' . (string)($mvt['libelle'] ?? ''),
        'Mode : ' . $mode,
        '',
        'Montant : ' . number_format((float)($mvt['montant'] ?? 0), 2, ',', ' ') . ' ' . (string)($mvt['devise'] ?? 'USD'),
        '',
        'Operateur : ' . (string)($mvt['created_by_name'] ?? ('#' . ($mvt['created_by'] ?? ''))),
        '',
        '---',
        'Recu valable comme justificatif interne.',
        'Genere le ' . date('d/m/Y H:i'),
    ];
    pdfOutputLines('Recu de caisse — ' . (string)($mvt['receipt_no'] ?? ''), $lines, $filename);
}

/**
 * Rapport de caisse bureau (période) — PDF téléchargeable.
 *
 * @param list<array> $rows mouvements (financeListCaisse)
 * @param array{USD:array{entrees:float,sorties:float,solde:float},CDF:array{entrees:float,sorties:float,solde:float}} $totals
 */
function pdfExportCaisseReport(string $from, string $to, array $rows, array $totals, string $operator = '', ?array $situation = null, ?array $report = null): void
{
    try {
        pdfEnsureFpdfLoaded();
    } catch (Throwable $e) {
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code(500);
        echo $e->getMessage();
        exit;
    }

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetAutoPageBreak(true, 12);
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->Cell(0, 8, pdfToLatin1('INVESTEE-GROUP / IM-SYSTEM — Rapport de caisse'), 0, 1);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 6, pdfToLatin1('Periode : ' . $from . ' -> ' . $to), 0, 1);
    $pdf->Cell(0, 6, pdfToLatin1('Genere le ' . date('d/m/Y H:i') . ($operator !== '' ? ' — ' . $operator : '')), 0, 1);
    $pdf->Ln(2);

    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 6, pdfToLatin1('Synthese'), 0, 1);
    $pdf->SetFont('Helvetica', '', 9);
    $fmt = static function (float $n): string {
        return number_format($n, 2, ',', ' ');
    };
    $repUsd = (float)($report['USD'] ?? 0);
    $repCdf = (float)($report['CDF'] ?? 0);
    if (abs($repUsd) > 0.009 || abs($repCdf) > 0.009) {
        $pdf->Cell(0, 5, pdfToLatin1('Report avant le ' . $from . '  :  USD ' . $fmt($repUsd) . '  |  CDF ' . $fmt($repCdf)), 0, 1);
    }
    $pdf->Cell(0, 5, pdfToLatin1('USD  Entrees: ' . $fmt((float)($totals['USD']['entrees'] ?? 0))
        . '  |  Sorties: ' . $fmt((float)($totals['USD']['sorties'] ?? 0))
        . '  |  Solde periode: ' . $fmt((float)($totals['USD']['solde'] ?? 0))), 0, 1);
    $pdf->Cell(0, 5, pdfToLatin1('CDF  Entrees: ' . $fmt((float)($totals['CDF']['entrees'] ?? 0))
        . '  |  Sorties: ' . $fmt((float)($totals['CDF']['sorties'] ?? 0))
        . '  |  Solde periode: ' . $fmt((float)($totals['CDF']['solde'] ?? 0))), 0, 1);
    $soldeRealUsd = $repUsd + (float)($totals['USD']['solde'] ?? 0);
    $soldeRealCdf = $repCdf + (float)($totals['CDF']['solde'] ?? 0);
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 6, pdfToLatin1('Solde reel en caisse  :  USD ' . $fmt($soldeRealUsd) . '  |  CDF ' . $fmt($soldeRealCdf)), 0, 1);
    $pdf->SetFont('Helvetica', '', 9);
    if (is_array($situation) && isset($situation['USD'])) {
        $usd = $situation['USD'];
        $pdf->Ln(2);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(0, 6, pdfToLatin1('Situation entreprise'), 0, 1);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(0, 5, pdfToLatin1('Recettes USD: ' . $fmt((float)($usd['recettes'] ?? 0))
            . '  |  Charges bureau: ' . $fmt((float)($usd['charges_bureau'] ?? 0))
            . '  |  Charges personnel: ' . $fmt((float)($usd['charges_personnel'] ?? 0))), 0, 1);
        $pdf->Cell(0, 5, pdfToLatin1('Autres charges: ' . $fmt((float)($usd['autres_charges'] ?? 0))
            . '  |  Resultat USD: ' . $fmt((float)($usd['resultat'] ?? 0))
            . '  |  Resultat CDF: ' . $fmt((float)($situation['CDF']['resultat'] ?? 0))), 0, 1);
        $detailPdf = static function (array $lines) use ($fmt): array {
            $out = [];
            foreach ($lines as $line) {
                $out[] = [
                    (string)($line['activity_name'] ?? '—'),
                    $fmt((float)($line['USD']['sorties'] ?? 0)),
                    $fmt((float)($line['CDF']['sorties'] ?? 0)),
                ];
            }
            return $out;
        };
        foreach ([
            ['Charges du bureau', $situation['detail_bureau'] ?? []],
            ['Charges du personnel', $situation['detail_personnel'] ?? []],
        ] as $block) {
            $drows = $detailPdf($block[1]);
            if (!$drows) {
                continue;
            }
            $pdf->Ln(2);
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->Cell(0, 5, pdfToLatin1((string)$block[0]), 0, 1);
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetFillColor(226, 232, 240);
            $dw = [90, 50, 50];
            $dh = ['Poste', 'Sorties USD', 'Sorties CDF'];
            foreach ($dh as $i => $h) {
                $pdf->Cell($dw[$i], 6, pdfToLatin1($h), 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetFont('Helvetica', '', 8);
            foreach ($drows as $dr) {
                foreach ($dr as $i => $c) {
                    $pdf->Cell($dw[$i], 5.5, pdfToLatin1((string)$c), 1, 0, $i === 0 ? 'L' : 'R');
                }
                $pdf->Ln();
            }
        }
    }
    $pdf->Ln(4);

    // Colonnes : Date | Sens | Montant | Devise | Activite | Tiers | Mode | Recu | Statut
    $w = [22, 18, 28, 14, 50, 40, 28, 32, 20];
    $headers = ['Date', 'Sens', 'Montant', 'Dev.', 'Activite', 'Tiers', 'Mode', 'Recu', 'Statut'];
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor(226, 232, 240);
    foreach ($headers as $i => $h) {
        $pdf->Cell($w[$i], 7, pdfToLatin1($h), 1, 0, 'C', true);
    }
    $pdf->Ln();

    $modes = [
        'especes' => 'Especes',
        'mobile_money' => 'Mobile money',
        'virement' => 'Virement',
        'cheque' => 'Cheque',
        'autre' => 'Autre',
    ];
    $pdf->SetFont('Helvetica', '', 7);
    $countValide = 0;
    foreach ($rows as $r) {
        $actName = (string)($r['activity_name'] ?? '');
        if (!empty($r['is_autre']) && trim((string)($r['activity_autre'] ?? '')) !== '') {
            $act = 'Autre — ' . trim((string)$r['activity_autre']);
        } else {
            $act = $actName !== '' ? $actName : (string)($r['activity_autre'] ?? '—');
        }
        $statut = (string)($r['statut'] ?? 'valide');
        if ($statut === 'valide') {
            $countValide++;
        }
        $cells = [
            (string)($r['date_ops'] ?? ''),
            (string)($r['sens'] ?? ''),
            $fmt((float)($r['montant'] ?? 0)),
            (string)($r['devise'] ?? 'USD'),
            substr((string)$act, 0, 40),
            substr((string)($r['tiers'] ?? ''), 0, 32),
            $modes[$r['mode_paiement'] ?? ''] ?? (string)($r['mode_paiement'] ?? ''),
            (string)($r['receipt_no'] ?? ''),
            $statut === 'annule' ? 'Annule' : 'OK',
        ];
        // Saut de page si besoin
        if ($pdf->GetY() > 185) {
            $pdf->AddPage();
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetFillColor(226, 232, 240);
            foreach ($headers as $i => $h) {
                $pdf->Cell($w[$i], 7, pdfToLatin1($h), 1, 0, 'C', true);
            }
            $pdf->Ln();
            $pdf->SetFont('Helvetica', '', 7);
        }
        foreach ($cells as $i => $c) {
            $align = ($i === 2) ? 'R' : 'L';
            $pdf->Cell($w[$i], 6, pdfToLatin1($c), 1, 0, $align);
        }
        $pdf->Ln();
    }

    if ($rows === []) {
        $pdf->Cell(array_sum($w), 8, pdfToLatin1('Aucun mouvement sur cette periode.'), 1, 1, 'C');
    }

    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->Cell(0, 5, pdfToLatin1(count($rows) . ' ligne(s) — ' . $countValide . ' valide(s). Document interne INVESTEE-GROUP.'), 0, 1);

    $filename = 'rapport-caisse-' . preg_replace('/[^0-9-]+/', '', $from) . '_' . preg_replace('/[^0-9-]+/', '', $to) . '.pdf';
    $pdf->Output('D', $filename);
    exit;
}

/**
 * Rapport structuré (titre + KPI + tableaux).
 *
 * @param list<array{title?:string,lines?:list<string>,table?:array{headers:list<string>,rows:list<list<string>>,widths?:list<float>}}> $sections
 */
function pdfExportStructuredReport(string $title, string $subtitle, array $sections, string $filename, string $orientation = 'P'): void
{
    try {
        pdfEnsureFpdfLoaded();
    } catch (Throwable $e) {
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code(500);
        echo $e->getMessage();
        exit;
    }

    $pdf = new FPDF($orientation, 'mm', 'A4');
    $pdf->SetAutoPageBreak(true, 12);
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->MultiCell(0, 7, pdfToLatin1($title));
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->MultiCell(0, 5, pdfToLatin1($subtitle));
    $pdf->MultiCell(0, 5, pdfToLatin1('INVESTEE-GROUP / IM-SYSTEM — Genere le ' . date('d/m/Y H:i')));
    $pdf->Ln(2);

    $pageLimit = $orientation === 'L' ? 185 : 270;

    foreach ($sections as $sec) {
        if ($pdf->GetY() > $pageLimit - 30) {
            $pdf->AddPage();
        }
        if (!empty($sec['title'])) {
            $pdf->Ln(2);
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->MultiCell(0, 6, pdfToLatin1((string)$sec['title']));
            $pdf->SetFont('Helvetica', '', 9);
        }
        foreach ($sec['lines'] ?? [] as $line) {
            $pdf->MultiCell(0, 5, pdfToLatin1((string)$line));
        }
        $table = $sec['table'] ?? null;
        if (is_array($table) && !empty($table['headers'])) {
            $headers = $table['headers'];
            $rows = $table['rows'] ?? [];
            $n = max(1, count($headers));
            $usable = $orientation === 'L' ? 277 : 190;
            $widths = $table['widths'] ?? null;
            if (!is_array($widths) || count($widths) !== $n) {
                $wEach = round($usable / $n, 2);
                $widths = array_fill(0, $n, $wEach);
            }
            $drawHeader = static function () use ($pdf, $headers, $widths): void {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetFillColor(226, 232, 240);
                foreach ($headers as $i => $h) {
                    $pdf->Cell((float)$widths[$i], 6, pdfToLatin1((string)$h), 1, 0, 'C', true);
                }
                $pdf->Ln();
                $pdf->SetFont('Helvetica', '', 7);
            };
            $drawHeader();
            foreach ($rows as $row) {
                if ($pdf->GetY() > $pageLimit) {
                    $pdf->AddPage();
                    $drawHeader();
                }
                for ($i = 0; $i < $n; $i++) {
                    $cell = (string)($row[$i] ?? '');
                    $pdf->Cell((float)$widths[$i], 5.5, pdfToLatin1(substr($cell, 0, 60)), 1, 0, 'L');
                }
                $pdf->Ln();
            }
            if ($rows === []) {
                $pdf->Cell(array_sum(array_map('floatval', $widths)), 6, pdfToLatin1('Aucune donnee.'), 1, 1, 'C');
            }
        }
    }

    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->Cell(0, 5, pdfToLatin1('Document interne INVESTEE-GROUP — usage direction.'), 0, 1);
    $pdf->Output('D', $filename);
    exit;
}

function pdfMoney(float $n, string $devise = 'USD'): string
{
    return number_format($n, 2, ',', ' ') . ' ' . $devise;
}

function pdfNd($v): string
{
    return $v === null || $v === '' ? 'N/D' : (string)$v;
}

function pdfSituationLines(array $sit, string $dev = 'USD'): array
{
    $b = $sit[$dev] ?? [];
    return [
        'Recettes : ' . pdfMoney((float)($b['recettes'] ?? 0), $dev),
        'Charges bureau : ' . pdfMoney((float)($b['charges_bureau'] ?? 0), $dev),
        'Charges personnel : ' . pdfMoney((float)($b['charges_personnel'] ?? 0), $dev),
        'Autres charges : ' . pdfMoney((float)($b['autres_charges'] ?? 0), $dev),
        'Resultat : ' . pdfMoney((float)($b['resultat'] ?? 0), $dev),
    ];
}

function pdfSituationChargeRows(array $lines): array
{
    $rows = [];
    foreach ($lines as $line) {
        $rows[] = [
            (string)($line['activity_name'] ?? '—'),
            pdfMoney((float)($line['USD']['sorties'] ?? 0)),
            pdfMoney((float)($line['CDF']['sorties'] ?? 0), 'CDF'),
        ];
    }
    return $rows;
}

/** Export PDF — Brief lundi + COMEX */
function pdfExportFinanceDashboard(PDO $db, string $month = ''): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $month = $month !== '' ? $month : date('Y-m');
    $brief = financeMondayBrief($db);
    $comex = financeComexMonthly($db, $month);
    $tot = $brief['encaissements'];
    $linesBrief = [
        'Solde bancaire : ' . ($brief['solde_bancaire'] === null ? 'N/D' : pdfMoney((float)$brief['solde_bancaire'], (string)$brief['solde_devise'])),
        'Encaissements sem. USD : ' . pdfMoney((float)$tot['USD']['entrees']),
        'Decaissements sem. USD : ' . pdfMoney((float)$tot['USD']['sorties']),
        'Charges bureau sem. : ' . pdfMoney((float)($brief['situation']['USD']['charges_bureau'] ?? 0)),
        'Charges personnel sem. : ' . pdfMoney((float)($brief['situation']['USD']['charges_personnel'] ?? 0)),
        'Resultat sem. USD : ' . pdfMoney((float)($brief['situation']['USD']['resultat'] ?? 0)),
        'Factures en attente : ' . (int)$brief['factures_attente']['count'] . ' (' . pdfMoney((float)$brief['factures_attente']['montant']) . ')',
        'Salaires a payer : ' . pdfMoney((float)$brief['salaires_a_payer']),
        'Fournisseurs a regler : ' . pdfMoney((float)$brief['fournisseurs_a_regler']),
        'Echeances fiscales sem. : ' . count($brief['echeances_fiscales']),
        'Plan semaine : ' . (int)$brief['plan_stats']['fait'] . '/' . (int)$brief['plan_stats']['total'] . ' faits',
        'Prevision 30j : ' . pdfMoney((float)$brief['forecast'][30]),
        'Prevision 60j : ' . pdfMoney((float)$brief['forecast'][60]),
        'Prevision 90j : ' . pdfMoney((float)$brief['forecast'][90]),
    ];
    $actRows = [];
    foreach ($comex['ca_par_activite'] as $p) {
        $kind = (string)($p['kind'] ?? ($p['activity']['kind'] ?? 'revenu'));
        $actRows[] = [
            financeActivityKindLabel($kind),
            (string)$p['activity']['name'],
            pdfMoney((float)$p['usd_entrees']),
            pdfMoney((float)$p['usd_sorties']),
            pdfMoney((float)$p['usd_marge']),
        ];
    }
    $linesComex = [
        'CA USD : ' . pdfMoney((float)$comex['ca_usd']),
        'Charges bureau : ' . pdfMoney((float)($comex['charges_bureau_usd'] ?? 0)),
        'Charges personnel : ' . pdfMoney((float)($comex['charges_personnel_usd'] ?? 0)),
        'Resultat net USD : ' . pdfMoney((float)$comex['resultat_net_usd']),
        'Tresorerie : ' . ($comex['tresorerie'] === null ? 'N/D' : pdfMoney((float)$comex['tresorerie'])),
        'Factures echues : ' . (int)$comex['factures_echues']['count'] . ' (' . pdfMoney((float)$comex['factures_echues']['montant']) . ')',
        'Taux recouvrement : ' . pdfNd($comex['taux_recouvrement'] !== null ? $comex['taux_recouvrement'] . '%' : null),
        'MRR : ' . pdfMoney((float)$comex['mrr']),
        'Nouveaux abo. : ' . (int)$comex['nouveaux_abonnements'],
        'Resiliations : ' . (int)$comex['resiliations'],
        'CAC : ' . ($comex['cac'] === null ? 'N/D' : pdfMoney((float)$comex['cac'])),
        'Valeur moy. client : ' . ($comex['valeur_moyenne_client'] === null ? 'N/D' : pdfMoney((float)$comex['valeur_moyenne_client'])),
        'Taux renouvellement : ' . pdfNd($comex['taux_renouvellement'] !== null ? $comex['taux_renouvellement'] . '%' : null),
    ];
    pdfExportStructuredReport(
        'Direction Finance — Brief & COMEX',
        'Semaine ' . $brief['week_start'] . ' -> ' . $brief['week_end'] . ' | Mois COMEX ' . $month,
        [
            ['title' => 'Brief lundi', 'lines' => $linesBrief],
            ['title' => 'Situation entreprise (mois COMEX)', 'lines' => pdfSituationLines($comex['situation'] ?? [])],
            ['title' => 'Charges bureau', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($comex['situation']['detail_bureau'] ?? []),
            ]],
            ['title' => 'Charges personnel', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($comex['situation']['detail_personnel'] ?? []),
            ]],
            ['title' => 'KPIs mensuels COMEX', 'lines' => $linesComex],
            ['title' => 'CA / charges par activite (USD)', 'table' => [
                'headers' => ['Categorie', 'Activite', 'Entrees', 'Sorties', 'Resultat'],
                'rows' => $actRows,
            ]],
        ],
        'rapport-direction-' . $month . '.pdf'
    );
}

function pdfExportFinanceTreasury(PDO $db, string $week = ''): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $week = $week !== '' ? financeWeekStart($week) : financeWeekStart();
    $we = financeWeekEnd($week);
    $tres = financeGetTreasuryWeek($db, $week);
    $totals = financeCaisseTotals($db, $week, $we);
    $forecast = financeCashForecast($db);
    $situation = financeSituationEntreprise($db, $week, $we);
    $taxes = $db->query("SELECT * FROM t_fin_tax_deadlines WHERE statut='a_venir' ORDER BY date_echeance ASC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
    $lines = [
        'Solde bancaire : ' . ($tres ? pdfMoney((float)$tres['solde_bancaire'], (string)$tres['devise']) : 'N/D'),
        'Salaires a payer : ' . ($tres ? pdfMoney((float)$tres['salaires_a_payer']) : '0'),
        'Fournisseurs a regler : ' . ($tres ? pdfMoney((float)$tres['fournisseurs_a_regler']) : '0'),
        'Notes : ' . (string)($tres['notes'] ?? '—'),
        'Encaissements caisse USD : ' . pdfMoney((float)$totals['USD']['entrees']),
        'Decaissements caisse USD : ' . pdfMoney((float)$totals['USD']['sorties']),
        'Charges bureau : ' . pdfMoney((float)$situation['USD']['charges_bureau']),
        'Charges personnel : ' . pdfMoney((float)$situation['USD']['charges_personnel']),
        'Resultat USD : ' . pdfMoney((float)$situation['USD']['resultat']),
        'Prevision 30j : ' . pdfMoney((float)$forecast[30]),
        'Prevision 60j : ' . pdfMoney((float)$forecast[60]),
        'Prevision 90j : ' . pdfMoney((float)$forecast[90]),
        (string)$forecast['assumptions'],
    ];
    $taxRows = [];
    foreach ($taxes as $t) {
        $taxRows[] = [
            (string)$t['libelle'],
            (string)$t['date_echeance'],
            pdfMoney((float)$t['montant'], (string)$t['devise']),
            (string)$t['statut'],
        ];
    }
    pdfExportStructuredReport(
        'Rapport Tresorerie',
        'Semaine ' . $week . ' -> ' . $we,
        [
            ['title' => 'Fiche hebdomadaire', 'lines' => $lines],
            ['title' => 'Situation entreprise (semaine)', 'lines' => pdfSituationLines($situation)],
            ['title' => 'Charges bureau', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($situation['detail_bureau'] ?? []),
            ]],
            ['title' => 'Charges personnel', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($situation['detail_personnel'] ?? []),
            ]],
            ['title' => 'Echeances fiscales a venir', 'table' => [
                'headers' => ['Libelle', 'Date', 'Montant', 'Statut'],
                'rows' => $taxRows,
            ]],
        ],
        'rapport-tresorerie-' . $week . '.pdf'
    );
}

function pdfExportFinanceBudget(PDO $db, int $year = 0): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $year = $year > 2000 ? $year : (int)date('Y');
    $rows = financeBudgetVsActual($db, $year);
    $tableRows = [];
    foreach ($rows as $r) {
        $b = $r['budget'];
        $tableRows[] = [
            (string)$b['activity_name'],
            (string)$b['nature'],
            (string)$b['cost_type'],
            pdfMoney((float)$r['prevu']),
            pdfMoney((float)$r['realise']),
            pdfMoney((float)$r['ecart']),
        ];
    }
    pdfExportStructuredReport(
        'Budget annuel ' . $year,
        'Prevu vs realise (caisse USD)',
        [[
            'title' => 'Lignes budgetaires',
            'table' => [
                'headers' => ['Activite', 'Nature', 'Type', 'Prevu', 'Realise', 'Ecart'],
                'rows' => $tableRows,
            ],
        ]],
        'rapport-budget-' . $year . '.pdf',
        'L'
    );
}

function pdfExportFinanceCosts(PDO $db): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $costs = financeListCostCatalog($db, false);
    $tableRows = [];
    foreach ($costs as $c) {
        $tableRows[] = [
            (string)$c['name'],
            (string)$c['cost_type'],
            pdfMoney((float)$c['montant_mensuel'], (string)$c['devise']),
            (string)($c['activity_name'] ?? '—'),
            !empty($c['is_active']) ? 'Oui' : 'Non',
        ];
    }
    pdfExportStructuredReport(
        'Catalogue couts fixes / variables',
        'Postes pour budget et previsions',
        [[
            'title' => 'Postes',
            'table' => [
                'headers' => ['Poste', 'Type', 'Mensuel', 'Activite', 'Actif'],
                'rows' => $tableRows,
            ],
        ]],
        'rapport-couts.pdf'
    );
}

function pdfExportFinanceProfitability(PDO $db, string $from = '', string $to = ''): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $from = $from !== '' ? $from : date('Y-m-01');
    $to = $to !== '' ? $to : date('Y-m-d');
    $rows = financeProfitabilityByActivity($db, $from, $to);
    $situation = financeSituationEntreprise($db, $from, $to);
    $tres = financeGetTreasuryWeek($db, financeWeekStart());
    $lines = array_merge(pdfSituationLines($situation), [
        'Solde bancaire : ' . ($tres ? pdfMoney((float)$tres['solde_bancaire'], (string)$tres['devise']) : 'N/D'),
        'Rappel : rentable sur le papier n\'equivaut pas a de l\'argent en banque.',
    ]);
    $tableRows = [];
    foreach ($rows as $p) {
        $kind = (string)($p['kind'] ?? 'revenu');
        $marge = (float)$p['usd_marge'];
        $verdict = in_array($kind, ['charge_bureau', 'charge_personnel'], true)
            ? 'Charge'
            : ($p['usd_entrees'] <= 0 && $p['usd_sorties'] <= 0 ? 'Sans flux' : ($marge > 0 ? 'Rentable' : ($marge < 0 ? 'Deficitaire' : 'Equilibre')));
        $tableRows[] = [
            financeActivityKindLabel($kind),
            (string)$p['activity']['name'],
            pdfMoney((float)$p['usd_entrees']),
            pdfMoney((float)$p['usd_sorties']),
            pdfMoney($marge),
            $verdict,
        ];
    }
    pdfExportStructuredReport(
        'Benefice et situation par activite',
        'Periode ' . $from . ' -> ' . $to,
        [
            ['title' => 'Situation entreprise', 'lines' => $lines],
            ['title' => 'Charges bureau', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($situation['detail_bureau'] ?? []),
            ]],
            ['title' => 'Charges personnel', 'table' => [
                'headers' => ['Poste', 'USD', 'CDF'],
                'rows' => pdfSituationChargeRows($situation['detail_personnel'] ?? []),
            ]],
            ['title' => 'Detail par activite', 'table' => [
                'headers' => ['Categorie', 'Activite', 'CA', 'Charges', 'Resultat', 'Verdict'],
                'rows' => $tableRows,
                'widths' => [40, 55, 35, 35, 35, 30],
            ]],
        ],
        'rapport-rentabilite-' . $from . '_' . $to . '.pdf',
        'L'
    );
}

function pdfExportFinancePlan(PDO $db, string $week = ''): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $week = $week !== '' ? financeWeekStart($week) : financeWeekStart();
    $plan = financeGetOrCreatePlanWeek($db, $week);
    $tasks = financeListPlanTasks($db, (int)$plan['id']);
    $stats = financePlanStats($db, (int)$plan['id']);
    $lines = [
        'Statut semaine : ' . (string)($plan['statut'] ?? ''),
        'Fait : ' . (int)$stats['fait'] . ' | Non fait : ' . (int)$stats['non_fait'] . ' | A faire : ' . (int)$stats['a_faire'] . ' | Total : ' . (int)$stats['total'],
    ];
    $tableRows = [];
    foreach ($tasks as $t) {
        $tableRows[] = [
            (string)$t['libelle'],
            (string)($t['assignee_name'] ?? ''),
            (string)($t['jour_prevu'] ?? '—'),
            (string)$t['statut'],
            (string)($t['motif_non_fait'] ?? ''),
        ];
    }
    pdfExportStructuredReport(
        'Planification hebdomadaire',
        'Semaine ' . $week . ' -> ' . financeWeekEnd($week),
        [
            ['title' => 'Synthese', 'lines' => $lines],
            ['title' => 'Taches', 'table' => [
            'headers' => ['Tache', 'Agents', 'Jour', 'Statut', 'Motif'],
                'rows' => $tableRows,
                'widths' => [70, 35, 25, 25, 50],
            ]],
        ],
        'rapport-plan-' . $week . '.pdf',
        'L'
    );
}

function pdfExportFinancePricing(PDO $db): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $comex = financeComexMonthly($db, date('Y-m'));
    $tiers = [];
    try {
        $tiers = $db->query('SELECT * FROM t_site_pricing_tiers WHERE is_active=1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
    }
    $reviews = $db->query('SELECT r.*, u.name AS author FROM t_fin_pricing_reviews r LEFT JOIN t_admin_users u ON u.id=r.created_by ORDER BY r.id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
    $lines = [
        'CAC du mois : ' . ($comex['cac'] === null ? 'N/D' : pdfMoney((float)$comex['cac'])),
        'Valeur moy. client : ' . ($comex['valeur_moyenne_client'] === null ? 'N/D' : pdfMoney((float)$comex['valeur_moyenne_client'])),
        'MRR : ' . pdfMoney((float)$comex['mrr']),
        'Depenses acquisition mois : ' . pdfMoney((float)$comex['acquisition_spend']),
    ];
    $tierRows = [];
    foreach ($tiers as $t) {
        $tierRows[] = [(string)$t['name'], (string)($t['license_text'] ?? ''), (string)($t['monthly_text'] ?? '')];
    }
    $revRows = [];
    foreach ($reviews as $r) {
        $revRows[] = [(string)$r['reviewed_at'], (string)($r['author'] ?? ''), substr((string)$r['notes'], 0, 80)];
    }
    pdfExportStructuredReport(
        'Revue politique tarifaire',
        'Mois ' . date('Y-m'),
        [
            ['title' => 'Indicateurs', 'lines' => $lines],
            ['title' => 'Formules actuelles', 'table' => [
                'headers' => ['Nom', 'Licence', 'Mensuel'],
                'rows' => $tierRows,
            ]],
            ['title' => 'Notes de revue', 'table' => [
                'headers' => ['Date', 'Auteur', 'Notes'],
                'rows' => $revRows,
            ]],
        ],
        'rapport-tarifs-' . date('Y-m') . '.pdf'
    );
}

function pdfExportFinanceCreances(PDO $db): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $aging = financeCollectionAging($db);
    $payeM = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut='paye' AND DATE(COALESCE(paye_at, echeance)) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
    $ouvert = (float)$db->query("SELECT COALESCE(SUM(montant),0) FROM t_crm_collections WHERE statut IN ('a_relancer','en_retard')")->fetchColumn();
    $tauxRec = ($payeM + $ouvert) > 0 ? round(100 * $payeM / ($payeM + $ouvert), 1) : null;
    $subs = $db->query('SELECT s.*, c.name AS client_name FROM t_crm_subscriptions s JOIN t_crm_clients c ON c.id=s.client_id ORDER BY s.date_fin ASC')->fetchAll(PDO::FETCH_ASSOC);
    $lines = [
        'Taux recouvrement (mois) : ' . ($tauxRec === null ? 'N/D' : $tauxRec . '%'),
        'Creances 0-30 j : ' . pdfMoney((float)$aging['buckets']['0_30']),
        'Creances 31-60 j : ' . pdfMoney((float)$aging['buckets']['31_60']),
        'Creances 60+ j : ' . pdfMoney((float)$aging['buckets']['60_plus']),
    ];
    $ageRows = [];
    foreach ($aging['rows'] as $col) {
        $ageRows[] = [
            (string)$col['client_name'],
            (string)$col['echeance'],
            (string)((int)$col['age_jours']) . ' j',
            pdfMoney((float)$col['montant']),
            (string)$col['statut'],
            !empty($col['derniere_relance_at']) ? substr((string)$col['derniere_relance_at'], 0, 16) : '—',
        ];
    }
    $subRows = [];
    foreach ($subs as $s) {
        $subRows[] = [
            (string)$s['client_name'],
            (string)$s['date_debut'] . ' -> ' . (string)$s['date_fin'],
            pdfMoney((float)$s['montant']) . ' (' . (string)$s['periodicite'] . ')',
            (string)$s['statut'],
        ];
    }
    pdfExportStructuredReport(
        'Rapport creances & recouvrement',
        'Suivi abonnements IM-SYSTEM',
        [
            ['title' => 'Synthese', 'lines' => $lines],
            ['title' => 'Echeances ouvertes', 'table' => [
                'headers' => ['Client', 'Echeance', 'Age', 'Montant', 'Statut', 'Relance'],
                'rows' => $ageRows,
                'widths' => [50, 28, 18, 30, 28, 36],
            ]],
            ['title' => 'Abonnements', 'table' => [
                'headers' => ['Client', 'Periode', 'Montant', 'Statut'],
                'rows' => $subRows,
            ]],
        ],
        'rapport-creances-' . date('Y-m-d') . '.pdf',
        'L'
    );
}

function pdfSaveContractFile(array $contract, array $client): string
{
    $dir = dirname(__DIR__) . '/storage/contracts';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    pdfEnsureFpdfLoaded();
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 14);
    $pdf->MultiCell(0, 8, pdfToLatin1('Contrat de suivi IM-SYSTEM'));
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Ln(4);
    foreach (pdfContractLines($contract, $client) as $line) {
        if (str_starts_with($line, '## ')) {
            $pdf->Ln(2);
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->MultiCell(0, 6, pdfToLatin1(substr($line, 3)));
            $pdf->SetFont('Helvetica', '', 10);
            continue;
        }
        $pdf->MultiCell(0, 5, pdfToLatin1($line));
    }
    $file = 'contract_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$contract['ref']) . '.pdf';
    $full = $dir . '/' . $file;
    $pdf->Output('F', $full);
    return 'storage/contracts/' . $file;
}

/**
 * Rapport PDF — synthèse dossiers / coûts par activité.
 *
 * @param array{statut?:string,activity_id?:int,type?:string,from?:string,to?:string} $filters
 */
function pdfExportFinanceDossiersReport(PDO $db, array $filters = []): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $statut = (string)($filters['statut'] ?? 'tous');
    $activityId = (int)($filters['activity_id'] ?? 0);
    $type = (string)($filters['type'] ?? 'tous');
    $from = (string)($filters['from'] ?? '');
    $to = (string)($filters['to'] ?? '');
    if ($from === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $from = date('Y-m-01');
    }
    if ($to === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $to = date('Y-m-d');
    }
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }

    $byAct = financeCostsByActivityFromDossiers(
        $db,
        $statut === 'tous' ? null : $statut,
        $activityId > 0 ? $activityId : null,
        $type === 'tous' ? null : $type,
        $from,
        $to
    );
    $dossiers = financeListDossiers(
        $db,
        $statut === 'tous' ? null : $statut,
        300,
        $activityId > 0 ? $activityId : null,
        $type === 'tous' ? null : $type,
        $from,
        $to
    );
    $types = financeDossierTypeLabels();
    $statuts = financeDossierStatutLabels();

    $totEnc = 0.0;
    $totAch = 0.0;
    foreach ($dossiers as $d) {
        $totEnc += (float)$d['encaissed_usd'];
        $totAch += (float)$d['achats_usd'];
    }

    $actRows = [];
    foreach ($byAct as $b) {
        $actRows[] = [
            (string)$b['activity']['name'],
            (string)(int)$b['nb_dossiers'],
            (string)(int)$b['nb_ouverts'],
            pdfMoney((float)$b['encaissed_usd']),
            pdfMoney((float)$b['achats_usd']),
            pdfMoney((float)$b['solde_usd']),
            pdfMoney((float)$b['cout_moyen_usd']),
            pdfMoney((float)$b['charge_ouverte_estimee_usd']),
        ];
    }
    $dosRows = [];
    foreach ($dossiers as $d) {
        $dosRows[] = [
            (string)$d['code'],
            substr((string)$d['titre'], 0, 36),
            substr((string)($d['activity_name'] ?? '—'), 0, 22),
            substr($types[$d['type_dossier']] ?? (string)$d['type_dossier'], 0, 18),
            pdfMoney((float)$d['encaissed_usd']),
            pdfMoney((float)$d['achats_usd']),
            pdfMoney((float)$d['solde_usd']),
            $statuts[$d['statut']] ?? (string)$d['statut'],
        ];
    }

    $filtreTxt = 'Periode : ' . $from . ' -> ' . $to
        . ' | Statut : ' . ($statut === 'tous' ? 'Tous' : ($statuts[$statut] ?? $statut))
        . ' | Type : ' . ($type === 'tous' ? 'Tous' : ($types[$type] ?? $type));
    if ($activityId > 0) {
        $act = financeGetActivity($db, $activityId);
        $filtreTxt .= ' | Activite : ' . (string)($act['name'] ?? ('#' . $activityId));
    }

    pdfExportStructuredReport(
        'Rapport dossiers / installations',
        $filtreTxt,
        [
            [
                'title' => 'Synthese',
                'lines' => [
                    'Nombre de dossiers : ' . count($dossiers),
                    'Total encaisse USD : ' . pdfMoney($totEnc),
                    'Total couts (achats) USD : ' . pdfMoney($totAch),
                    'Solde global USD : ' . pdfMoney($totEnc - $totAch),
                ],
            ],
            [
                'title' => 'Couts par activite',
                'table' => [
                    'headers' => ['Activite', 'Nb', 'Ouv.', 'Encaisse', 'Couts', 'Solde', 'Moy.', 'Charge est.'],
                    'rows' => $actRows,
                    'widths' => [45, 12, 14, 28, 28, 28, 26, 30],
                ],
            ],
            [
                'title' => 'Liste des dossiers',
                'table' => [
                    'headers' => ['Code', 'Titre', 'Activite', 'Type', 'Encaisse', 'Couts', 'Solde', 'Statut'],
                    'rows' => $dosRows,
                    'widths' => [28, 48, 32, 28, 26, 26, 26, 22],
                ],
            ],
        ],
        'rapport-dossiers-' . preg_replace('/[^0-9-]+/', '', $from) . '_' . preg_replace('/[^0-9-]+/', '', $to) . '.pdf',
        'L'
    );
}

/**
 * Rapport PDF — détail d'un dossier (encaissements + achats).
 */
function pdfExportFinanceDossierDetail(PDO $db, int $dossierId, ?string $from = null, ?string $to = null): void
{
    require_once __DIR__ . '/finance.php';
    financeEnsureTables($db);
    $dos = financeGetDossier($db, $dossierId);
    if (!$dos) {
        throw new RuntimeException('Dossier introuvable.');
    }
    $from = ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) ? $from : null;
    $to = ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) ? $to : null;
    $tot = financeDossierTotals($db, $dossierId, $from, $to);
    $ops = financeListDossierMouvements($db, $dossierId, $from, $to);
    $types = financeDossierTypeLabels();
    $statuts = financeDossierStatutLabels();

    $period = ($from && $to) ? ($from . ' -> ' . $to) : 'Toutes periodes';
    $mvtRows = [];
    foreach ($ops as $r) {
        $isIn = ($r['sens'] ?? '') === 'ENTREE';
        $mvtRows[] = [
            (string)$r['date_ops'],
            $isIn ? 'Encaissement' : 'Achat',
            pdfMoney((float)$r['montant'], (string)$r['devise']),
            substr((string)($r['libelle'] ?? ''), 0, 40),
            substr((string)($r['tiers'] ?? ''), 0, 28),
            substr((string)($r['notes'] ?? ''), 0, 36),
            (string)($r['receipt_no'] ?? ''),
        ];
    }

    $lines = [
        'Encaisse USD : ' . pdfMoney($tot['USD']['entrees']),
        'Achats / couts USD : ' . pdfMoney($tot['USD']['sorties']),
        'Solde USD : ' . pdfMoney($tot['USD']['solde']),
        'Solde CDF : ' . pdfMoney($tot['CDF']['solde'], 'CDF'),
    ];
    if (!empty($dos['montant_devis'])) {
        $lines[] = 'Devis : ' . pdfMoney((float)$dos['montant_devis'], (string)$dos['devise']);
    }

    pdfExportStructuredReport(
        'Dossier ' . (string)$dos['code'] . ' — ' . (string)$dos['titre'],
        'Activite : ' . (string)($dos['activity_name'] ?? '—')
            . ' | Type : ' . ($types[$dos['type_dossier']] ?? (string)$dos['type_dossier'])
            . ' | Client : ' . (string)($dos['client_name'] ?? '—')
            . ' | Statut : ' . ($statuts[$dos['statut']] ?? (string)$dos['statut'])
            . ' | Periode : ' . $period,
        [
            ['title' => 'Soldes', 'lines' => $lines],
            [
                'title' => 'Mouvements (quoi / combien / qui / pourquoi)',
                'table' => [
                    'headers' => ['Date', 'Type', 'Combien', 'Quoi', 'Qui', 'Pourquoi', 'Recu'],
                    'rows' => $mvtRows,
                    'widths' => [22, 26, 28, 52, 36, 48, 28],
                ],
            ],
        ],
        'dossier-' . preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)$dos['code']) . '.pdf',
        'L'
    );
}

