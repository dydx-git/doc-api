<?php

namespace Controller;

use DatabaseConnector;
use DateTime;
use enums\Company;
use GmailAuthenticator;
use GmailClientHelper;
use Medoo\Medoo;
use ReminderMailer;
use utilities\WorkTimeCalculator;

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

        $monthStartDate = WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime']->format('Y-m');

        $relevantThreads = $threadsHelper->readAllInAMonth();

        foreach ($relevantThreads as $threadId) {
            $threadsHelper->save($threadId);
            foreach ($threadsHelper->getThread($threadId) as $message) {
                $messageId = $message->getId();
                $date = $messagesHelper->getDateTimeFromHexId($messageId);
                if ($date->format('Y-m') != $monthStartDate) {
                    var_dump($messageId . ' ' . $date->format('Y-m'));
                    continue;
                }
                // the colons in key names are important
                $messagesHelper->save([':id' => $messageId, ':threadid' => $threadId, ':date' => $date->format('Y-m-d H:i:s')]);
            }
        }
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }

    public function sendReminderEmailsAction()
    {
        $reminderMailer = new ReminderMailer();

        return $reminderMailer->send();
    }

    public function authAction()
    {
        $company = new Company(3);
        new GmailAuthenticator($company);
    }
}
