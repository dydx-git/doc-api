<?php

namespace Controller;

use DatabaseConnector;
use enums\Company;
use GmailAuthenticator;
use GmailClientHelper;
use Medoo\Medoo;
use ReminderMailer;

class EmailController extends Controller
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function collectMonthlyMessages(string $id)
    {
        $company = new Company((int)$id);
        $gmail = new GmailAuthenticator($company);
        $threadsHelper = $gmail->getThreadsHelper();
        $messagesHelper = $gmail->getMessagesHelper();

        $relevantThreads = $threadsHelper->readAllInAMonth();

        foreach ($relevantThreads as $threadId) {
            $i = 0;
            $data = [];
            $threadsHelper->save($threadId);
            foreach ($threadsHelper->getThread($threadId) as $message) {
                $data[$i]['id'] = $message->getId();
                $data[$i]['threadid'] = $threadId;
                $i++;
            }
            $messagesHelper->save($data);
        }
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }

    public function sendReminderEmailsAction()
    {
        $reminderMailer = new ReminderMailer();

        $reminderMailer->send();
    }

    public function authAction()
    {
        $company = new Company(3);
        $auth = new GmailAuthenticator($company);
    }
}
