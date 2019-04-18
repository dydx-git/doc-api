<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $user_id = $_POST['id'];
    if ($_GET['action'] == 'collection') {
        $object = new Invoice($pdo, 'invoice', 'id');
        $object->status($user_id);
    } else {
        $object = new DatabaseTable($pdo, 'design', 'id');
        $object->status($user_id);
    }
} else {
    exit("The file that you're looking for could not be found");
}
