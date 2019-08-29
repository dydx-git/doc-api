<?php

require '../vendor/autoload.php';

require_once __DIR__ . '/../public/models/get-stats.php';

use PHPMailer\PHPMailer\PHPMailer;

$clientsTable = new DatabaseTable($pdo, 'client', 'id');
$now = new DateTime();
$mail = new PHPMailer();
$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');

$client_ids_to_mail = array_replace($slower_now_id, $clients_leaving_id);

$clients = $clientsTable->read(['id', 'email', 'companyid']);

foreach ($clients as $key => $value) {
    $client_by_ids[$value['id']]['email'] = $value['email'];
    $client_by_ids[$value['id']]['companyid'] = $value['companyid'];
}

$clients_to_mail = array_intersect_key($client_by_ids, $client_ids_to_mail);
$email_passes = $authentication->read(['id', 'password']);
$email_passes = array_column($email_passes, 'password', 'id');

$mail_content = "Any new orders?";
$mailer = new Mail($mail, "Any new orders?", $mail_content);

foreach ($clients_to_mail as $key => $value) {
    $mailer->mailto("Anon", "alikhan172839@gmail.com", $email_passes[$value['companyid']], $value['email']);
    if (!$mail->Send()) {
        echo $mail->ErrorInfo;
    } else {
        echo "Mail sent";
    }
}
// var_dump($clients_to_mail);
