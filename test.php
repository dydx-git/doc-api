<?php

use PHPMailer\PHPMailer\PHPMailer;

$login = new Login($pdo);
var_dump($login->forgot_password("jefftr"));
