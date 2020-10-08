<?php

require __DIR__ . '/vendor/autoload.php';

$reminderMailer = new ReminderMailer();
$reminderMailer->send();
