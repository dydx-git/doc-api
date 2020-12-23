<?php

use Controller\EmailController;
use enums\Company;

require __DIR__ . '/vendor/autoload.php';

$company = new Company(1);
$gmail = new GmailAuthenticator($company);
$threadsHelper = $gmail->getThreadsHelper();
$threadsHelper->verifyDesignEntry();

// $emailController = new EmailController();
// var_dump($emailController->collectMonthlyMessages(1));

// foreach ($relevantThreads as $threadId) {
//     foreach ($gmail->getThread($threadId) as $message) {
//         $gmail->getMessageDetails($message->getId())['img'];
//     }
// }
// $gmail->getMultipleMessagesDetails(['176580648155b853', '176578666ae7c2ae']);

// $relevantThreads = $gmail->readAllInAMonth();