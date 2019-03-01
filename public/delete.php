<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    include __DIR__ . "/../../doc_includes/DatabaseConnection.php";
    require __DIR__ . "/../classes/DatabaseTable.php";
    $id = $_POST['id'];

    if ($_GET['action']=='client'){
        $object = new CRUD($pdo, 'client', 'id');
    } else{
        $object = new CRUD($pdo, 'design', 'id');
    }
    $object->delete($id);
} else {
	exit("The file that you're looking for could not be found");
}