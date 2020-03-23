<?php

use PHPMailer\PHPMailer\PHPMailer;

$companiesTable = new DatabaseTable($pdo, 'company', 'id');
$authentication = new DatabaseTable($pdo, '2fa_pass', 'id');

$mail = new PHPMailer();
$mailer = new Mail($mail);

$mail_initializer = new MailInitializer($authentication, $companiesTable, $mailer);

var_dump($mail_initializer->Start(1));
