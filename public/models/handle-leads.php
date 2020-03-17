<?php

require_once __DIR__.'/../../index.php';

$leadsTable = new DatabaseTable($pdo, 'content', 'id');
$employeesTable = new DatabaseTable($pdo, 'employee', 'id');

$current_user = $authenticator->get_username();

$all_employees = $employeesTable->read(['id', 'username']);
$all_employees_by_username = array_column($all_employees, 'id', 'username');

$leads_content = $_POST['content'] ?? null;

$current_user_id = $all_employees_by_username[$current_user];

$user_leads = $leadsTable->findById(['id', 'content', 'date'], ['employee' => $current_user_id]);

$start_time = new DateTime();
$start_time->setTime(18, 00);

$end_time = new DateTime('+1 day');
$end_time->setTime(3, 0);

$now = new DateTime();

$statistics = new Statistics();

if ($now->format('H') < 3) {
    $start_time->setTime(00, 00);
    $end_time->modify('-1 day');
}

$leads_today = $statistics->relevant_designs($user_leads, $start_time, $end_time);
$leads_today = end($leads_today);

if (is_null($leads_today)) {
    $start_time->modify('-1 day');
    $start_time->setTime(18, 00);

    $end_time->setTime(3, 0);

    $leads_today = $statistics->relevant_designs($user_leads, $start_time, $end_time);
    $leads_today = $leads_today[0];
}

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
