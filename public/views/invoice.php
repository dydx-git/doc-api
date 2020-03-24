<?php

$url = 'model';
require_once __DIR__.'/../../index.php';
if ('True' == $isAuthenticated) {
    if (!isset($clientid)) {
        $now = new DateTime('-1 month');

        $clientid = $_GET['id'];

        if ('null' != $_GET['month']) {
            $monthName = DateTime::createFromFormat('Y-m', $_GET['month'])->format('F');
            $now->modify($monthName);
        }

        $is_emailing_on = $_GET['emailing'] ?? 0;

        $clientsTable = new DatabaseTable($pdo, 'client', 'id');
        $designsTable = new DatabaseTable($pdo, 'design', 'id');
        $invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
    } else {
        $is_generate_all = true;
    }

    $designs = $designsTable->findById(
        [
            'id', 'name', 'price', 'clientid', 'date', ],
        ['clientid' => $clientid],
        $now,
        ['date']
    );

    $client = $clientsTable->findById(
        [
            'id', 'name', 'email', 'phone', 'address', 'paym', 'companyid', ],
        ['id' => $clientid]
    );

    $paym = [
        'tc' => [
            'method_name' => 'Transaction',
            'definition' => (3.2 / 100), ],
        'pp' => [
            'method_name' => 'PayPal',
            'definition' => (2.9 / 100), ],
        'cc' => [
            'method_name' => 'Credit Card',
            'definition' => (2.39 / 100), ],
        'ch' => [
            'method_name' => 'Check',
            'definition' => 0, ], ];

    $amount = 0;

    $result = $invoicesTable->findById(
        ['id'],
        ['clientid' => $clientid],
        $now
    );
    $result = empty($result) ? $result : $result['id'];

    if (!is_numeric($result)) {
        if (!empty($designs)) {
            $invoicesTable->insert([
                'clientid' => $clientid,
                'date' => $now,
                'amount' => $amount,
            ]);
        }

        $result = $invoicesTable->findById(
            ['id'],
            ['clientid' => $clientid],
            $now
        );
        $result = empty($result) ? $result : $result['id'];
    }

    // The following conditional was used because if a single
    // design is returned from the db, it isn't presented as a
    // multi-dimensional array but all the operations in twig
    // are 2D array based.. so this check converts the 1D returned
    // to 2D for invoice processing

    if (array_key_exists(0, $designs)) {
        $jobs = $designs;
    } else {
        $jobs[] = $designs;
    }

    if (!empty($designs)) {
        $amount = array_sum(array_column($jobs, 'price'));
        $charges = $amount * $paym[$client['paym']]['definition'];

        $invoicesTable->update([
            'id' => $result,
            'amount' => $amount,
            'awss' => $amount + $charges,
        ]);
    }

    unset($jobs);

    $client['paym'] = $paym[$client['paym']]['method_name'];

    if (!empty($designs)) {
        if (!isset($is_generate_all)) {
            if (1 == $client['companyid']) {
                echo $twig->render('client/invoice/itec.html.php', [
                    'result' => $result,
                    'client' => $client,
                    'designs' => $designs,
                    'amount' => $amount,
                    'charges' => $charges,
                    'now' => $now, 
                    'should_email' => $is_emailing_on]);
            } elseif (2 == $client['companyid']) {
                echo $twig->render('client/invoice/bww.html.php', [
                    'result' => $result,
                    'client' => $client,
                    'designs' => $designs,
                    'amount' => $amount,
                    'charges' => $charges,
                    'now' => $now, 
                    'should_email' => $is_emailing_on]);
            } elseif (3 == $client['companyid']) {
                echo $twig->render('client/invoice/thread.html.php', [
                    'result' => $result,
                    'client' => $client,
                    'designs' => $designs,
                    'amount' => $amount,
                    'charges' => $charges,
                    'now' => $now, 
                    'should_email' => $is_emailing_on]);
            }
        }
    } else {
        include_once __DIR__.'/../../templates/nav.html.php';
        echo $twig->render('client/invoice/zero.html.php', [
            'client' => $client['name'],
            'now' => $now, ]);
        // echo '<h1 style="">' . 'No jobs found for ' . $client['name'] . ' in ' . $now->format('M Y');
        // echo '<br />' . 'Invoice generation will be skipped.' . '</h1>';
    }
} else {
    exit("The file that you're looking for could not be found");
}
