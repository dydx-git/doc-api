<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
	include __DIR__ . "/../../doc_includes/DatabaseConnection.php";
	require __DIR__ . "/../classes/DatabaseTable.php";

	$now = new DateTime();
	$object = new CRUD($pdo, 'design', 'id');
	$duplicate = $object->findDuplicate($now->format('Y-m-d'));
	$duplicates = [];

	foreach ($duplicate as $item) {
	 	//var_dump($item['name']);
	 	if (in_array ($item['name'], $duplicates)){

	 	} else{
	 		$duplicates[] = $item['name'];
	 	}
	}
	//var_dump($duplicates);
	//echo $duplicate[1]['name'];
	echo json_encode($duplicates);
} else {
	exit("The file that you're looking for could not be found");
}