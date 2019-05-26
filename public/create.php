<?php

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {
    try {
        require __DIR__ . '/../vendor/autoload.php';

        if (isset($_POST['order_name']) && isset($_POST['client_id']) && isset($_POST['price'])) {
            $object = new DatabaseTable($pdo, 'design', 'id');
            $object->insert([
                'name' => $_POST['order_name'],
                'clientid' => $_POST['client_id'],
                'vendorid' => $_POST['vendor'],
                'date' => new DateTime(),
                'rush' => $_POST['rush'],
                'price' => $_POST['price']]);
        } else {
            $object = new DatabaseTable($pdo, 'client', 'id');
            $_POST = array_filter($_POST);
            $parameters = [
                'name' => null,
                'email' => null,
                'phone' => null,
                'address' => null,
                'paym' => null,
                'companyid' => null,
                'employeeid' => null];

            foreach ($parameters as $key => $value) {
                if (array_key_exists($key, $_POST)) {
                    $parameters[$key] = $_POST[$key];
                } else {
                    unset($parameters[$key]);
                }
            }
            $object->insert($parameters);
        }
    } catch (PDOException $e) {
        echo 'Database error: ' . $e->getMessage() . ' in ' .
        $e->getFile() . ':' . $e->getLine();
    }
} else {
    exit("The file that you're looking for could not be found");
}
