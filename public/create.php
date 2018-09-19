<?php
try {
    include __DIR__ . "/../includes/DatabaseConnection.php";
    require __DIR__ . "/../classes/DatabaseTable.php";
    if (isset($_POST['order_name']) && isset($_POST['client_id']) && isset($_POST['price'])) {
        $object = new CRUD($pdo, 'design', 'id');
        var_dump($_POST);
        
        $object->insert([
            'name' => $_POST['order_name'],
            'clientid' => $_POST['client_id'],
            'vendorid' => $_POST['vendor'],
            'date' => new DateTime(),
            'rush' => $_POST['rush'],
            'price' => $_POST['price']]);
    } else{
        $object = new CRUD($pdo, 'client', 'id');
        $object->insert([
            'name' => $_POST['client_name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address'],
            'paym' => $_POST['pay_m'],
            'companyid' => $_POST['company_id'],
            'employeeid' => $_POST['employee_id']]);
    }
} catch (PDOException $e) {
    echo 'Database error: ' . $e->getMessage() . ' in ' .
    $e->getFile() . ':' . $e->getLine();
}
