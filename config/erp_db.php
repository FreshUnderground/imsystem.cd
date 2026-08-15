<?php
/**
 * Credentials MySQL tenant — alignés sur ebesoins_manager/real_db_apis/config.php
 *
 * L’IP, le user et le mot de passe peuvent changer : mettre à jour CE fichier
 * (ou les variables TENANT_DB_* dans .env qui ont priorité).
 *
 * Ne jamais utiliser le compte site imsystem / 231212 pour les BD clients.
 */
return [
    'host' => '91.216.107.185',
    'port' => '3306',
    'user' => 'inves2504808',
    'pass' => '31nzzasdnh',
    // Base catalogue licences (lookup licence_key → database_name)
    'licence_db' => 'inves2504808',
    'api_base' => 'https://imsystem.investee-group.com/real_db_apis', // api.imsystem.cd HS (licence DB) — basculer quand déployé

];
