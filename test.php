<?php

use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer();
$mailer = new Mail($mail);
$mailer->mailTo(["name" => "admin", "email" => 'muhammadtahatron@gmail.com']);
