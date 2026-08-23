<?php
// /article/12 via dossier (nginx try_files $uri/)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0 && isset($_SERVER['REQUEST_URI'])) {
    if (preg_match('#/article/([0-9]+)#', (string)$_SERVER['REQUEST_URI'], $m)) {
        $id = (int)$m[1];
    }
}
if ($id > 0) {
    $_GET['id'] = (string)$id;
}
require dirname(__DIR__) . '/article.php';
