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

    public function collectMonthlyMessagesAction()
    {
        $result = $this->database->select('company', 'id');
        foreach ($result as $companyId) {
            $company = new Company((int)$companyId);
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
                        continue;
                    }
                    // the colons in key names are important
                    $messagesHelper->save([':id' => $messageId, ':threadid' => $threadId, ':date' => $date->format('Y-m-d H:i:s')]);
                }
            }
        }
    }

    public function verifyDesignEntriesAction()
    {
        $result = $this->database->select('company', 'id');
        foreach ($result as $companyId) {
            $company = new Company((int)$companyId);
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getMessagesHelper();
            $gmail->verifyDesignEntry();
        }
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
