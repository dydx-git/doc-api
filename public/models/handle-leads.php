<?php

// TODO
// refactor all this code into a Leads.php class
// in the next iteration

require_once __DIR__.'/../../index.php';

$leadsTable = new DatabaseTable($pdo, 'content', 'id');
$employeesTable = new DatabaseTable($pdo, 'employee', 'id');
$now = new DateTime();

$current_user = $authenticator->get_username();

$all_employees = $employeesTable->read(['id', 'username']);
$all_employees_by_username = array_column($all_employees, 'id', 'username');

$leads_content = $_POST['content'] ?? null;

$current_user_id = $all_employees_by_username[$current_user];

if (is_null($leads_content)) {
    // the if statement basically handles the
    // loading part of the script while the else
    // part handles saving
    $couple_weeks_ago = new DateTime('-2 weeks');
    $leads_today = $leadsTable->findById(
        ['id', 'content', 'date'],
        ['employeeid' => $current_user_id],
        [$couple_weeks_ago, $now],
        ['date', 'DESC LIMIT 1']
    );
    echo urldecode($leads_today['content']);
} else {
    $start_time = new DateTime();
    $start_time->setTime(18, 00);

    $end_time = new DateTime('+1 day');
    $end_time->setTime(3, 0);

    if ($now->format('H') < 3) {
        $start_time->setTime(00, 00);
        $end_time->modify('-1 day');
    }

    $leads_today = $leadsTable->findById(
        ['id', 'content', 'date'],
        ['employeeid' => $current_user_id],
        [$start_time, $end_time],
        ['date', 'DESC LIMIT 1']
    );

    if (count($leads_today) <= 0) {
        $leadsTable->insert([
            'content' => urlencode($leads_content),
            'employeeid' => $current_user_id,
        ]);
    } else {
        $content_difference = (
            strlen($leads_content) - strlen($leads_today['content'])
        ) / abs(
            strlen($leads_today['content'])
        );
        if ($content_difference < -.60) {
            // if more than 60% content is missing from
            // the new submission as compared to the
            // last one then do NOT save.
            echo 'Changes not saved';
        } else {
            $leadsTable->insert([
                'id' => $leads_today['id'],
                'content' => urlencode($leads_content),
                'employeeid' => $current_user_id,
            ], true);
        }
    }
}
