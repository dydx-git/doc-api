<?php

require __DIR__.'/../../../index.php';
ini_set('max_execution_time', '0');
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer();
$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
$encryption_key = openssl_digest(php_uname(), 'SHA256', true);
$cryptor = new Cryptor($encryption_key);
$mailer = new Mail($mail);

$previous_month = new DateTime('-1 month');
$invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
$clientsTable = new DatabaseTable($pdo, 'client', 'id');
$companiesTable = new DatabaseTable($pdo, 'company', 'id');

$invoices = $invoicesTable->read(['id', 'clientid', 'date', 'status'], $previous_month);
$clients = $clientsTable->read(['id', 'name', 'email', 'companyid', 'paym']);

$invoice_mailing = new InvoiceMailing($clients, $invoices);

if ($invoice_mailing->is_month_correct()) {
    $invoicing_clients = $invoice_mailing->get_invoicing_clients();
}

$companies = $companiesTable->read(['id', 'name', 'email', 'paym_link', 'website', 'address']);
foreach ($companies as $company) {
    $companies_by_id[$company['id']] = $company;
    unset($companies_by_id[$company['id']]['id']);
}

if (!empty($invoicing_clients)) {
    $email_passes = $authentication->read(['id', 'password']);
    $email_passes = array_column($email_passes, 'password', 'id');
    $clientSecret = $email_passes['4'];

    foreach ($invoicing_clients as $key => $value) {
        $current_company = $companies_by_id[$value['companyid']];
        $email_pass = $email_passes[$value['companyid']];
        $password = $cryptor->decrypt($email_pass);
        $company_mail = $current_company['email'];
        $full_name = explode(' ', $value['name']);

        $mailer->initializeAuthentication($clientSecret, $password, $company_mail, $current_company['name']);
        
        if ($value['paym'] != 'pp') {
            $value['paym'] = 'cc';
        }

        $email_content = file_get_contents(__DIR__ . '/../../../templates/client/invoice-email/' . $value['paym'] . '/email.html');

        $info_variables = [
            'EnterNameHere' => $full_name[0], 
            'EnterInvoicePeriodHere' => $previous_month->format('F, Y'),
            'EnterLinkHere' => $current_company['website'] . $current_company['paym_link'],
            'EnterCompanyNameHere' => $current_company['name'],
            'EnterCompanyWebsiteHere' => $current_company['website'],
            'EnterCompanyEmailHere' => $current_company['email'],
            'EnterCompanyAddressHere' => $current_company['address']
        ];

        foreach ($info_variables as $info_replace => $company_info) {
            $email_content = str_replace($info_replace, $company_info, $email_content);

        }
        
        $mailer->setContent('Invoice #' . $value['invoiceid'] . ' for the month of ' . $previous_month->format('F Y'), $email_content);

        $mailer->mailTo($value);

        $mailer->clearSenderInfo();
    }
}


