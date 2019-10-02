<?php

ini_set('max_execution_time', '0');
use PHPMailer\PHPMailer\PHPMailer;

$url = 'model';
require_once __DIR__ . "/../index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/../vendor/autoload.php';

    $evaluation_time = new DateTime('-8 months');
    $designsTable = new DatabaseTable($pdo, 'design', 'id');
    $clientsTable = new DatabaseTable($pdo, 'client', 'id');
    $companiesTable = new DatabaseTable($pdo, 'company', 'id');
    $statistics = new Statistics($evaluation_time);
    $now = new DateTime();
    $mail = new PHPMailer();
    $authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
    $emailsTable = new DatabaseTable($pdo, 'follow_up', 'id');
    $encryption_key = openssl_digest(php_uname(), 'SHA256', true);
    $cryptor = new Cryptor($encryption_key);

    $company_mails = [
        'iTec Designs' => 'itecdesigns0@gmail.com',
        'Buffalo Web Work' => 'buffalowebwork@gmail.com',
        'Thread Tapes' => 'threadtapes@gmail.com'];

    $mail_content = "Any new orders?";
    $mailer = new Mail($mail, "Any new orders?", $mail_content);

    $clients = $clientsTable->read([
        'id', 'name', 'email', 'companyid', 'date_added']);
    $designs = $designsTable->read([
        'id', 'name', 'price', 'clientid', 'vendorid', 'date']);
    $companies = $companiesTable->read([
        'id', 'name']);
    $follow_ups = $emailsTable->read([
        'id', 'email', 'frequency', 'last_emailed']);

    $companies = array_column($companies, 'name', 'id');

    $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    $jobs_per_client = $statistics->client_monthly_jobs($designs, $clients);

    $clients_to_mail = $mailer->getClientsToMail($follow_ups, $clients, $avg_jobs_per_client, $jobs_per_client);

    $clients_to_mail_today = $mailer->getClientsToMailToday($clients_to_mail);

    // $mailer->updateLastEmailed($emailsTable, $clients_to_mail);

    // $sorted_client_mails = $mailer->sortClientsByCompanyId($clients_to_mail_today);

    $email_passes = $authentication->read(['id', 'password']);
    $email_passes = array_column($email_passes, 'password', 'id');

    foreach ($clients_to_mail_today as $key => $value) {
    	$email_pass = $email_passes[$value['companyid']];
    	$password = $cryptor->decrypt($email_pass);
    	$company_mail = $company_mails[$companies[$value['companyid']]];

    	$mailer->mailFrom($company_mail, $password);
    	$mailer->setContent("Hello " . $value['name'], 'Any new orders?');
    	$mailer->mailTo($value);

    	$mailer->clearSenderInfo();
    }

    $missing_freqs = $mailer->getMissingFrequencyEntries($follow_ups);

    $mailer->insertNewMailingEntries($emailsTable, $follow_ups, $clients_to_mail);

    if (!empty($_POST)) {
        foreach ($_POST as $key => $value) {
            $new_frequencies[$key] = (int) $value;
        }
        $mailer->updateFrequency($emailsTable, $new_frequencies);
    }

} else {
    exit("The file that you're looking for could not be found");
}
