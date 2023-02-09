<?php

use enums\UserEmailProcessMode;
use Readers\ClientsReader;
use utilities\WorkTimeCalculator;

class GmailThreadsHelper extends GmailClientHelper
{
    protected function listIds(string $userId, string $query)
    {
        $pageToken = null;
        $messages = [];
        $opt_param = [];
        do {
            try {
                if ($pageToken) {
                    $opt_param['pageToken'] = $pageToken;
                }
                if ($query) {
                    $opt_param['q'] = $query;
                }
                $opt_param['maxResults'] = 1000;
                $response = $this->service->users_threads->listUsersThreads($userId, $opt_param);

                if ($response->getThreads()) {
                    $messages = array_merge($messages, $response->getThreads());
                    $pageToken = $response->getNextPageToken();
                }
            } catch (Exception $e) {
                echo 'An error occurred: ' . $e->getMessage();
            }
        } while ($pageToken);

        return array_column($messages, 'id');
    }

    public function save(string $threadId)
    {
        $dataParameters = [
            ':id' => $threadId,
            ':companyid' => $this->company->getValue()
        ];

        $query = 'INSERT IGNORE INTO <gmail_threads> (<id>, <companyid>) VALUES (:id, :companyid)';
        return $this->database->query($query, $dataParameters)->rowCount() !== 0 ? true : false;
    }

    public function readUnRepliedEmails(string $timeRangeFromNow = '-1 week') : array
    {
        $endTime = new DateTime('+1 day');
        $baseTime = new DateTime('+1 day');
        $baseTime = $baseTime->modify($timeRangeFromNow);
        $relevantThreadIds = $this->readAllWithinARange(['baseTime' => $baseTime, 'endTime' => $endTime], false);

        $unRepliedThreadIds = [];
        $clientsReader = new ClientsReader();
        $clientEmails = $clientsReader->getAllEmails();

        foreach ($relevantThreadIds as $threadId) {
            $msgId = $this->getThreadLastMessageId($threadId);
            if (!$msgId) continue;

            $msg = $this->getMessageDetails($msgId, UserEmailProcessMode::EXCEPTME(), $clientEmails);

            if ($msg)
                $unRepliedThreadIds[] = $threadId;
        }

        return array_unique($unRepliedThreadIds);
    }

    public function getClientLastEmailedDetails(string $emails, int $count = 1)
    {
        $clientEmail = ClientsReader::parseMultipleEmails($emails);
        $clientEmail = !is_array($clientEmail) ? [$clientEmail] : $clientEmail;
        $lastEmailedDateByEmail = [];
        $baseDate = new DateTime('-1 year');

        $sortByDate = function (array $a, array $b) {
            $a = new DateTime($a['date']);
            $b = new DateTime($b['date']);
            return $a <=> $b;
        };

        foreach ($clientEmail as $email) {
            $threadIds = $this->listIds(
                'me',
                "from:({$this->currentAuthenticatedUserEmail}) to:({$email}) after:{$baseDate->format('Y/n/j')}"
            );

            $messages = [];
            while ($threadIds && count($messages) < $count) {
                $id = array_shift($threadIds);
                $msg = $this->getMessageDetails($this->getThreadLastMessageId($id), UserEmailProcessMode::EVERYONE());
                if ($msg) {
                    $messages[] = $msg;
                }
            }
            if ($messages) {
                usort($messages, $sortByDate);
                $lastEmailedDateByEmail[$email] = $messages;
            }
        }

        return $lastEmailedDateByEmail;
    }

    public function getLocalSavedProcessedUnmatchedThreadsIds()
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        $results = $this->database->select(
            'gmail_msgs',
            [
                '[>]gmail_threads' => ['threadid' => 'id']
            ],
            [
                'gmail_threads.id(id)'
            ],
            [
                'is_processed' => 1,
                'gmail_msgs.date[<>](date)' => [
                    $dateRange['baseTime']->format('Y-m-d'),
                    $dateRange['endTime']->format('Y-m-d')
                ],
                'email_match' => null,
                'companyid' => $this->company->getValue()
            ]
        );
        return array_column($results, 'id');
    }

    // public function markPayPalPayment()
    // {
    //     // this method is not used and does not work
    //     $invoicesReader = new InvoicesReader();
    //     $unpaidClients = $invoicesReader->Read($this->company, true);
    //     $acceptableSubjects = [
    //         "you've got money" => '/^(\V+) sent you \$[\d,]+(?:\.\d+)?/i',
    //         "notification of payme" => '/[._a-zA-Z0-9-]+@[._a-zA-Z0-9-]+/i',
    //         "payment received from" => '/[._a-zA-Z0-9-]+@[._a-zA-Z0-9-]+/i'
    //     ];
    //     $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
    //     $relevantMessageIds = $this->listIds(
    //         "me",
    //         "is:inbox after:{$dateRange['baseTime']->format('Y/n/j')} AND before:{$dateRange['endTime']->format('Y/n/j')} from:(service@paypal.com)"
    //     );
    //     foreach ($relevantMessageIds as $id) {
    //         $detail = $this->getMessageDetails($id, [], true);
    //         $possibleCandidate = reset($detail['designName']);
    //         $possibleCandidate = strtolower(substr($possibleCandidate, 0, 21));

    //         if (!array_key_exists($possibleCandidate, $acceptableSubjects)) {
    //             continue;
    //         }
    //         $pattern = $acceptableSubjects[$possibleCandidate];
    //         preg_match_all($pattern, $detail['bodyPlain'], $matches);

    //         var_dump($matches);
    //     }
    // }

    public function addLabel(string $labelId, string $threadId)
    {
        $request = new Google_Service_Gmail_ModifyThreadRequest();
        $request->setAddLabelIds([$labelId]);
        return $this->service->users_threads->modify('me', $threadId, $request);
    }
}
