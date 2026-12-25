<?php

// Penerus permintaan untuk server PHP bawaan: file di folder public dilayani langsung.
$alamat = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$publik = dirname(__DIR__).'/public';

if ($alamat !== '/' && ! str_contains($alamat, '..') && is_file($publik.$alamat) && ! str_ends_with($alamat, '.php')) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publik.'/index.php';
require $publik.'/index.php';
