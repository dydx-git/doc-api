<?php

use enums\Company;

require __DIR__ . '/vendor/autoload.php';

$company = new Company(1);
$gmail = new GmailAuthenticator($company);
$gmail = $gmail->getMessagesHelper();

// $relevantThreads = $gmail->readAllEmailsInAMonth('-1', true);
// foreach ($relevantThreads as $threadId) {
//     foreach ($gmail->getThread($threadId) as $message) {
//         echo $gmail->getMessageDetails($message->getId())['body'];
//     }
// }
// $gmail->getMultipleMessagesDetails(['176580648155b853', '176578666ae7c2ae']);

$gmail->readAllInAMonth();
