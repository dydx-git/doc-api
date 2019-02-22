<?php
    include __DIR__ . "/../../doc_includes/DatabaseConnection.php";
    require __DIR__ . "/../classes/DatabaseTable.php";
    $id = $_POST['id'];

    if ($_GET['action']=='client'){
        $object = new CRUD($pdo, 'client', 'id');
    } else{
        $object = new CRUD($pdo, 'design', 'id');
    }
    $object->delete($id);
?>