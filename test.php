<?php

use Controller\EmailController;
use enums\Company;

require __DIR__ . '/vendor/autoload.php';

$emailController = new EmailController();
$emailController->collectMonthlyMessages(1);

// foreach ($relevantThreads as $threadId) {
//     foreach ($gmail->getThread($threadId) as $message) {
//         $gmail->getMessageDetails($message->getId())['img'];
//     }
// }
// $gmail->getMultipleMessagesDetails(['176580648155b853', '176578666ae7c2ae']);

// $relevantThreads = $gmail->readAllInAMonth();