<?php

require_once __DIR__.'/../../index.php';

$leadsTable = new DatabaseTable($pdo, 'content', 'id');
$employeesTable = new DatabaseTable($pdo, 'employee', 'id');

$current_user = $authenticator->get_username();

$all_employees = $employeesTable->read(['id', 'username']);
$all_employees_by_username = array_column($all_employees, 'id', 'username');

$leads_content = $_POST['content'] ?? null;

$current_user_id = $all_employees_by_username[$current_user];

$now = new DateTime();
$couple_weeks = new DateTime('-2 weeks');

$leads_today = $leadsTable->findById(
    ['id', 'content', 'date'],
    ['employee' => $current_user_id],
    [$couple_weeks, $now],
    ['date', 'DESC LIMIT 1']
);

if (is_null($leads_content)) {
    echo $leads_today['content'];
    die();
}

if (!is_null($leads_today) && !array_key_exists(1, $leads_today)) {
    $content_difference = (strlen($leads_content) - strlen($leads_today['content'])) / abs(strlen($leads_today['content']));
    if ($content_difference < -.60) {
        // if more than 60% content is missing from
        // the new submission as compared to the
        // last one then do NOT save.
        echo 'Changes not saved';
        die();
    }
    $leadsTable->insert([
        'id' => $leads_today['id'],
        'content' => $leads_content,
        'employeeid' => $current_user_id,
    ], true);
}

if (is_null($leads_today)) {
    $leadsTable->insert([
        'content' => urlencode($leads_content),
        'employeeid' => $current_user_id,
    ]);
}
