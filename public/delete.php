<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $id = $_POST['id'];
    if ($_GET['action'] == 'client') {
        $object = new DatabaseTable($pdo, 'client', 'id');
    } else {
        $object = new DatabaseTable($pdo, 'design', 'id');
    }
    $object->delete($id);
} else {
    exit("The file that you're looking for could not be found");
}
