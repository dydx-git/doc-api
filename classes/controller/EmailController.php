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

    public function collectGmailMessagesAction()
    {
        $result = $this->database->select('company', 'id');
        $now = new DateTime();
        $aWeekAgo = new DateTime('-1 week');
        $monthStartDate = WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime']->format('Y-m');
        foreach ($result as $companyId) {
            $company = new Company((int)$companyId);
            $gmail = new GmailAuthenticator($company);
            $threadsHelper = $gmail->getThreadsHelper();
            $messagesHelper = $gmail->getMessagesHelper();

            $messagesBeforeFifthOfMonth = $this->database->count('gmail_msgs', [
                'date[<>]' => [
                    $aWeekAgo->format('Y-m-d H:i:s'),
                    $now->format("Y-m-d H:i:s"),
                ]
            ]);

            // assuming that we receive atleast 100 emails in total
            // from all companies in a week
            if ($messagesBeforeFifthOfMonth > 100) {
                $relevantThreads = $threadsHelper->readAllInAWeek();
            } else {
                $relevantThreads = $threadsHelper->readAllInAMonth();
            }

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
        return true;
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
