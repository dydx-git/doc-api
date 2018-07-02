<?php

include __DIR__ . "/../includes/DatabaseConnection.php";
require __DIR__ . "/../classes/DatabaseTable.php";

$now = new DateTime();
$now->modify('-1 month');

$object = new CRUD($pdo, 'design', 'id');
$duplicate = $object->findDuplicate($now->format('Y-m-d'));
$duplicates = [];

foreach ($duplicate as $item) {
 	//var_dump($item['name']);
 	$duplicates[] = $item['name'];
}
//var_dump($duplicates);
//echo $duplicate[1]['name'];
echo json_encode($duplicates);
