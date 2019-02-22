<?php

require_once __DIR__ . "/classes/BasicAuthTable.php";

$temp_pdo = new PDO('mysql:host=localhost;dbname=doc;charset=utf8', 'root', '');

$authenticator = new BasicAuth($temp_pdo, 'authentication', 'id');
$trusted_IPs = array_values($authenticator->findAll(['ip_address']));
// if (array_search('134', $trusted_IPs)) {
//     echo 'Works';
// }
var_dump($trusted_IPs);
