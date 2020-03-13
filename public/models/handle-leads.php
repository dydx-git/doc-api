<?php

$leadsTable = new DatabaseTable($pdo, 'content', 'id');
$employeesTable = new DatabaseTable($pdo, 'employee', 'id');

$current_user = $authenticator->get_username();

$all_employees = $employeesTable->read(['id', 'username']);
$all_employees_by_username = array_column($all_employees, 'id', 'username');

$leads_content = $_POST['content'];
$current_user_id = $all_employees_by_username[$current_user];

$leads_today = $leadsTable->findById(['date'], ['employee' => $current_user_id]);

var_dump($leads_today);
// $object->insert([]);
