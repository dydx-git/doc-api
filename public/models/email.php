<?php

ini_set('max_execution_time', '0');
use PHPMailer\PHPMailer\PHPMailer;

$url = 'model';
require_once __DIR__ . "/../../index.php";
if ($isAuthenticated == 'True') {

    require __DIR__ . '/../../vendor/autoload.php';

    $mail = new PHPMailer();
    $authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
    $encryption_key = openssl_digest(php_uname(), 'SHA256', true);
    $cryptor = new Cryptor($encryption_key);

    $company_mails = [
        'iTec Designs' => 'itecdesigns0@gmail.com',
        'Buffalo Web Work' => 'buffalowebwork@gmail.com',
        'Thread Tapes' => 'threadtapes@gmail.com'];

    $mailer = new Mail($mail);

    $follow_ups = $emailsTable->read([
        'id', 'email', 'frequency', 'last_emailed']);

    $companies = $companiesTable->read(['id', 'name']);
    $companies = array_column($companies, 'name', 'id');

    $clients_to_mail = $mailer->getClientsToMail($follow_ups, $clients, $slower_now, $clients_leaving);

    $mailer->insertNewMailingEntries($emailsTable, $follow_ups, $clients_to_mail);

    $mailer->updateClientEmails($emailsTable, $follow_ups, $clients);
    
    $clients_to_mail_today = $mailer->getClientsToMailToday($clients_to_mail);

    $mailer->removeInactiveMails($emailsTable, $follow_ups, $clients_to_mail);

    if (!empty($clients_to_mail_today)) {
        $email_passes = $authentication->read(['id', 'password']);
        $email_passes = array_column($email_passes, 'password', 'id');

        foreach ($clients_to_mail_today as $key => $value) {
            $email_pass = $email_passes[$value['companyid']];
            $password = $cryptor->decrypt($email_pass);
            $company_mail = $company_mails[$companies[$value['companyid']]];

            $mailer->mailFrom($companies[$value['companyid']], $company_mail, $password);
            $mailer->setContent("Hello " . $value['name'], 'Any new orders?');
            $mailer->mailTo($value);

            $mailer->clearSenderInfo();
        }

        $mailer->updateLastEmailed($emailsTable, $clients_to_mail_today);
    }

} else {
    exit("The file that you're looking for could not be found");
}
