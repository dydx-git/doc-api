<?php

$url = 'model';
require_once __DIR__ . "/index.php";

$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
$encryption_key = openssl_digest(php_uname(), 'SHA256', true);
$cryptor = new Cryptor($encryption_key);

$cryptor->encrypt();