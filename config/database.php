<?php
require_once __DIR__ . '/env.php';

return [
    'host'     => siteEnv('DB_HOST', '127.0.0.1'),
    'port'     => siteEnv('DB_PORT', '3306'),
    'dbname'   => siteEnv('DB_NAME', 'imsystem'),
    'username' => siteEnv('DB_USER', 'root'),
    'password' => siteEnv('DB_PASS', ''),
    'charset'  => 'utf8mb4',
];
