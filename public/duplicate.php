<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    require __DIR__ . '/../vendor/autoload.php';

    $now = new DateTime();
    $object = new DatabaseTable($pdo, 'design', 'id');
    $duplicate = $object->findDuplicate();
    $duplicate = array_column(
        array_values(
                        array_unique($duplicate, SORT_REGULAR)
                    ),
        'name'
    );

    echo json_encode($duplicate);
} else {
    exit("The file that you're looking for could not be found");
}
