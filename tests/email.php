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

    $companies = array_column($companies, 'name', 'id');

    $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    $jobs_per_client = $statistics->client_monthly_jobs($designs, $clients);

    $clients_to_mail = $mailer->getClientsToMail($clients, $avg_jobs_per_client, $jobs_per_client);

    $sorted_client_mails = $mailer->sortClientsByCompanyId($clients_to_mail);

    $email_passes = $authentication->read(['id', 'password']);
    $email_passes = array_column($email_passes, 'password', 'id');

    for ($i = 1; $i <= count($sorted_client_mails); $i++) {
        $email_pass = $email_passes[$i];
        $password = $cryptor->decrypt($email_pass);
        $company_mail = $company_mails[$companies[$i]];

        $mailer->mailFrom($company_mail, $password);
        $mailing_clients_per_company = array_column($sorted_client_mails[$i], 'email');
        var_dump($mailer->mailTo([$mailing_clients_per_company]));
    }

    foreach ($clients_to_mail as $key => $value) {
        $email_pass = $email_passes[$value['companyid']];
        $password = $cryptor->decrypt($email_pass);
        $mailer->mailTo("Anon", "alikhan172839@gmail.com", $password, ['al.dighton@outlook.com', 'itecdesigns0@gmail.com', 'alikhan172839@']);
        // if (!$mail->Send()) {
        //     echo $mail->ErrorInfo;
        // } else {
        //     echo "Mail sent";
        // }
    }

    $follow_ups = $emailsTable->read(['id', 'email', 'frequency', 'last_emailed']);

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
