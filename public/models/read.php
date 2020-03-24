<?php

require_once __DIR__.'/../../../../doc_includes/DatabaseConnection.php';

try {
    require __DIR__.'/../../vendor/autoload.php';

    $pastMonth = new DateTime('-40 days');
    $now = new DateTime();

    $clientsTable = new DatabaseTable($pdo, 'client', 'id');

    if ('design' == $_GET['action']) {
        $designsTable = new DatabaseTable($pdo, 'design', 'id');

        $vendorsTable = new DatabaseTable($pdo, 'vendor', 'id');

        $vendors = $vendorsTable->read(['id', 'name']);

        $designs = $designsTable->read([
            'id', 'serial', 'name', 'price',
            'clientid', 'vendorid', 'status',
            'date', 'rush',
        ], [$pastMonth, $now]);

        $orders = new Order($designs);

        $client_ids = array_column($designs, 'clientid');

        if (!empty($client_ids)) {
            $clients = $clientsTable->findById(['id', 'name'], ['id' => $client_ids]);
        }

        $result = $orders->bindOrdersToClients($clients, $vendors);
    } elseif ('client' == $_GET['action']) {
        $employeesTable = new DatabaseTable($pdo, 'employee', 'id');
        $current_user = $authenticator->get_username();

        $payment_methods = [
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check',
            'tc' => 'Not Available', ];

        $all_employees = $employeesTable->read(['id', 'username']);
        $all_employees_by_username = array_column($all_employees, 'id', 'username');

        // $clients = $clientsTable->read(
        //     [
        //         'id', 'name', 'email', 'phone', 'paym', 'employeeid', ],
        //     null,
        //     ['id', 'DESC']
        // );

        $employee_username_id = $all_employees_by_username[$current_user];

        $employee_username_id = ('admin' == $current_user) ? null : $employee_username_id;

        $clients = $clientsTable->findById(
            [
                'id', 'name', 'email', 'phone', 'paym', 'employeeid', 'address', ],
            [
                'employeeid' => [$employee_username_id], ],
            null,
            ['id', 'DESC']
        );

        if ('admin' != $current_user) {
            foreach ($clients as $client) {
                $client['paym'] = (empty($client['paym'])) ? 'Not Available' : $payment_methods[$client['paym']];
                $result[] = $client;
            }
        } else {
            $employee_ids = array_column($clients, 'employeeid');

            $employees = $employeesTable->findById(['id', 'name'], ['id' => $employee_ids]);

            $employees_ids = array_column($employees, 'id');

            foreach ($clients as $client) {
                $client['employeeid'] = $employees[array_search($client['employeeid'], $employees_ids)]['name'];
                $client['paym'] = (empty($client['paym'])) ? 'Not Available' : $payment_methods[$client['paym']];

                $result[] = $client;
            }
        }
    }
    echo json_encode($result);
} catch (PDOException $e) {
    echo 'Database error: '.$e->getMessage().' in '.
    $e->getFile().':'.$e->getLine();
}
