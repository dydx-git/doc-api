<?php

ini_set('max_execution_time', '0');
require __DIR__.'/../../../vendor/autoload.php';
require_once __DIR__.'/../../../../../doc_includes/DatabaseConnection.php';
use PHPMailer\PHPMailer\PHPMailer;

$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
$invoicesTable = new DatabaseTable($pdo, 'invoice', 'id');
$clientsTable = new DatabaseTable($pdo, 'client', 'id');
$companiesTable = new DatabaseTable($pdo, 'company', 'id');

$mail = new PHPMailer();
$mailer = new Mail($mail);

$mail_initializer = new MailInitializer($authentication, $companiesTable, $mailer);

$previous_month = new DateTime('-1 month');

$invoices = $invoicesTable->read(['id', 'clientid', 'date', 'status'], $previous_month);
$clients = $clientsTable->read(['id', 'name', 'email', 'companyid', 'paym']);

$invoice_mailing = new InvoiceMailing($clients, $invoices);

$client_id = (!empty($_POST)) ? $_POST['clientId'] : die();

if ($invoice_mailing->is_month_correct()) {
    $invoicing_clients = $invoice_mailing->get_invoicing_clients();
    if (!array_key_exists($client_id, $invoicing_clients)) {
        die();
    }
}

$invoicing_client = $invoicing_clients[$client_id];

$pdf_arr = explode(',', $_POST['pdfFile']);
$file_name = $_POST['fileName'];
$pdf_blob = base64_decode($pdf_arr[1], true);

if (!empty($invoicing_client)) {
    $full_name = explode(' ', $invoicing_client['name']);

    $current_company_id = $invoicing_client['companyid'];
    $mailer = $mail_initializer->Start($current_company_id);

    if ('pp' != $invoicing_client['paym']) {
        $invoicing_client['paym'] = 'cc';
    }

    $email_content = file_get_contents(__DIR__.'/../../../templates/client/invoice-email/'.$invoicing_client['paym'].'/email.html');

    $current_company = $mail_initializer->get_companies_info($current_company_id);

    $info_variables = [
        'EnterNameHere' => $full_name[0],
        'EnterInvoicePeriodHere' => $previous_month->format('F, Y'),
        'EnterLinkHere' => $current_company['website'].$current_company['paym_link'],
        'EnterCompanyNameHere' => $current_company['name'],
        'EnterCompanyWebsiteHere' => $current_company['website'],
        'EnterCompanyEmailHere' => $current_company['email'],
        'EnterCompanyAddressHere' => $current_company['address'],
    ];

    foreach ($info_variables as $info_replace => $company_info) {
        $email_content = str_replace($info_replace, $company_info, $email_content);
    }

    $mailer->setContent('Invoice #'.$invoicing_client['invoiceid'].' for the month of '.$previous_month->format('F Y'), $email_content);
    $mailer->addBlobAttachment($pdf_blob, $file_name.'.pdf');

    $mailer->mailTo($invoicing_client);

    $mailer->clearSenderInfo();
}
