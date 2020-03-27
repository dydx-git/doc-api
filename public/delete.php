<?php

$url = 'model';
require_once __DIR__.'/../index.php';
if ('True' == $isAuthenticated) {
    require __DIR__.'/../vendor/autoload.php';
    $action = $_GET['action'] ?? $action;

    $id = $_POST['id'];
    if ('client' == $action) {
        $object = new DatabaseTable($pdo, 'client', 'id');
    } else {
        $object = new DatabaseTable($pdo, 'design', 'id');
    }
    $object->delete($id);
} else {
    exit("The file that you're looking for could not be found");
}
