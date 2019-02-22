<?php

require_once __DIR__ . "classes/BasicAuthTable.php";

$vendor_pdo = new PDO('mysql:host=localhost;dbname=doc;charset=utf8', 'root', '');

$authenticator = new BasicAuthTable($vendor_pdo, '')
var_dump($_POST);