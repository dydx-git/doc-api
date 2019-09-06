<?php

ini_set('max_execution_time', '0');

require '../vendor/autoload.php';

require_once __DIR__ . '/../public/models/get-stats.php';

use PHPMailer\PHPMailer\PHPMailer;

$clientsTable = new DatabaseTable($pdo, 'client', 'id');
$now = new DateTime();
$mail = new PHPMailer();
$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');
$emailsTable = new DatabaseTable($pdo, 'follow_up', 'id');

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

$encryption_key = openssl_digest(php_uname(), 'SHA256', true);
$cryptor = new Cryptor($encryption_key);

// foreach ($clients_to_mail as $key => $value) {
//     $email_pass = $email_passes[$value['companyid']];
//     $password = $cryptor->decrypt($email_pass);
//     $mailer->mailto("Anon", "alikhan172839@gmail.com", $password, $value['email']);
//     if (!$mail->Send()) {
//         echo $mail->ErrorInfo;
//     } else {
//         echo "Mail sent";
//     }
// }

$follow_ups = $emailsTable->read(['id', 'email', 'frequency', 'last_emailed']);

foreach ($follow_ups as $follow_up) {
    if ($follow_up['frequency'] == 0) {
        $missing_freqs[] = $follow_up;
    }
}

$follow_ups = array_column($follow_ups, 'email', 'id');
$new_follow_ups = array_diff_key($clients_to_mail, $follow_ups);

if (!empty($new_follow_ups)) {
    foreach ($new_follow_ups as $key => $value) {
        $emailsTable->insert([
            'id' => $key,
            'email' => $value['email']]);
    }
}
