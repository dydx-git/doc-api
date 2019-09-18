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
    $statistics = new Statistics($evaluation_time);
    $now = new DateTime();
    $mail = new PHPMailer();
    $authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
    $emailsTable = new DatabaseTable($pdo, 'follow_up', 'id');

    $clients = $clientsTable->read([
        'id', 'name', 'email', 'companyid', 'date_added']);
    $designs = $designsTable->read([
        'id', 'name', 'price', 'clientid', 'vendorid', 'date']);

    $avg_jobs_per_client = $statistics->client_average($designs, $clients);

    $jobs_per_client = $statistics->client_monthly_jobs($designs, $clients);

    $clients_leaving = array_diff_key($avg_jobs_per_client, $jobs_per_client);
    $clients_staying = array_intersect_key($jobs_per_client, $avg_jobs_per_client);

    foreach ($clients_staying as $key => $value) {
        $difference[$key] = $avg_jobs_per_client[$key] - $value;
        $slower_now[$key] = $difference[$key];
    }

    $client_ids_to_mail = array_replace($slower_now, $clients_leaving);

    foreach ($clients as $key => $value) {
        $client_by_ids[$value['id']]['email'] = $value['email'];
        $client_by_ids[$value['id']]['companyid'] = $value['companyid'];
    }

    $clients_to_mail = array_intersect_key($client_by_ids, $client_ids_to_mail);

    $email_passes = $authentication->read(['id', 'password']);
    $email_passes = array_column($email_passes, 'password', 'id');

    $mail_content = "Any new orders?";
    $mailer = new Mail($mail, "Any new orders?", $mail_content);

    $encryption_key = openssl_digest(php_uname(), 'SHA256', true);
    $cryptor = new Cryptor($encryption_key);

    // foreach ($clients_to_mail as $key => $value) {
    //     $email_pass = $email_passes[$value['companyid']];
    //     $password = $cryptor->decrypt($email_pass);
    //     $mailer->mailTo("Anon", "alikhan172839@gmail.com", $password, $value['email']);
    //     if (!$mail->Send()) {
    //         echo $mail->ErrorInfo;
    //     } else {
    //         echo "Mail sent";
    //     }
    // }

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
