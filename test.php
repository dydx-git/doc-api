<?php

use enums\Company;
use Readers\ClientsReader;
use Readers\OrdersReader;
use wataridori\SFS\SimpleFuzzySearch;

require __DIR__ . '/vendor/autoload.php';

$company = new Company(1);
$gmail = new GmailAuthenticator($company);
$threadsHelper = $gmail->getThreadsHelper();
$threadsHelper->verifyDesignEntry();
// $clientsReader = new ClientsReader();
// $emails = $clientsReader->getAllEmails();
// var_dump($threadsHelper->isEmailProcessingNeeded('jerry@medertees.com', $emails));

// $reader = new OrdersReader();
// $designs = $reader->readSelected(['design.id(id)',
// 'design.name(design(name))',
// 'date',
// 'clientid']);

// $searcher = new SimpleFuzzySearch($designs, ['name']);
// var_dump($searcher->search("Wisconsin Citizens Vector"));


// $emailController = new EmailController();
// var_dump($emailController->collectMonthlyMessages(1));

// foreach ($relevantThreads as $threadId) {
//     foreach ($gmail->getThread($threadId) as $message) {
//         $gmail->getMessageDetails($message->getId())['img'];
//     }
// }
// $gmail->getMultipleMessagesDetails(['176580648155b853', '176578666ae7c2ae']);

// $relevantThreads = $gmail->readAllInAMonth();