<?php

ini_set('max_execution_time', '0');
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer();
$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
$encryption_key = openssl_digest(php_uname(), 'SHA256', true);
$cryptor = new Cryptor($encryption_key);
$mailer = new Mail($mail);

$company_mails = [
    'iTec Designs' => 'itecdesigns0@gmail.com',
    'Buffalo Web Work' => 'buffalowebwork@gmail.com',
    'Thread Tapes' => 'threadtapes@gmail.com', ];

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

$companies = $companiesTable->read(['id', 'name']);
$companies = array_column($companies, 'name', 'id');

if (!empty($invoicing_clients)) {
    $email_passes = $authentication->read(['id', 'password']);
    $email_passes = array_column($email_passes, 'password', 'id');
    $clientSecret = $email_passes['4'];

    foreach ($invoicing_clients as $key => $value) {
        $email_pass = $email_passes[$value['companyid']];
        $password = $cryptor->decrypt($email_pass);
        $company_mail = $company_mails[$companies[$value['companyid']]];
        $full_name = explode(' ', $value['name']);

        $mailer->initializeAuthentication($clientSecret, $password, $company_mail, $companies[$value['companyid']]);
        
        //TODO//
        // Generate content for invoice template
        $mailer->setContent('Invoice #' . $value['invoiceid'] . ' for the month of ', 'Hello '.$full_name[0].',<br><br>Do you have any orders right now that you can send us for Digitizing or Vector Art? <br><br>Kindly reply back to this email with the orders you have that you can outsource to us. <br><br> Thanks,<br>Sales Dept.<br>'.$companies[$value['companyid']]);

        $mailer->mailTo($value);

        $mailer->clearSenderInfo();
    }

    var_dump($invoicing_clients);
}


