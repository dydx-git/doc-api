<?php

use Readers\CompaniesReader;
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

    public function addLabel(string $labelId, string $threadId)
    {
        $request = new Google_Service_Gmail_ModifyThreadRequest();
        $request->setAddLabelIds([$labelId]);
        return $this->service->users_threads->modify('me', $threadId, $request);
    }
}
