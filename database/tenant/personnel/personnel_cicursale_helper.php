<?php
/**
 * Validation succursale pour operations personnel (avances, emprunts).
 * Seul le cicursale enregistre sur l'operation (t_avance.cicursale) compte.
 */

function personnelCicursaleLooksInvalid(string $cicursale, string $user): bool
{
    $cic = trim($cicursale);
    $usr = trim($user);
    if ($cic === '') {
        return true;
    }
    if ($usr !== '' && strcasecmp($cic, $usr) === 0) {
        return true;
    }

    return false;
}

function personnelResolveCicursale(PDO $pdo, array $data): string
{
    $cic = trim((string) ($data['cicursale'] ?? ''));
    $user = trim((string) ($data['user'] ?? ''));

    if (personnelCicursaleLooksInvalid($cic, $user)) {
        throw new Exception('Succursale de l\'operation (cicursale) obligatoire');
    }

    return $cic;
}

function personnelRepairAvanceCicursale(PDO $pdo): int
{
    return 0;
}

/**
 * Periode paie liee a l'avance (mois/annee). Fallback sur date_avance.
 *
 * @return array{mois: int, annee: int}
 */
function personnelResolveMoisAnnee(array $data): array
{
    $mois = isset($data['mois']) && $data['mois'] !== '' ? (int) $data['mois'] : null;
    $annee = isset($data['annee']) && $data['annee'] !== '' ? (int) $data['annee'] : null;

    if (($mois === null || $mois < 1 || $mois > 12) && !empty($data['date_avance'])) {
        $ts = strtotime((string) $data['date_avance']);
        if ($ts !== false) {
            $mois = (int) date('n', $ts);
            if ($annee === null || $annee < 1980) {
                $annee = (int) date('Y', $ts);
            }
        }
    }

    if ($mois === null || $mois < 1 || $mois > 12) {
        $mois = (int) date('n');
    }
    if ($annee === null || $annee < 1980) {
        $annee = (int) date('Y');
    }

    return ['mois' => $mois, 'annee' => $annee];
}
