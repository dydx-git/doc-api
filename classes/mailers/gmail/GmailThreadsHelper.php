<?php

use Readers\CompaniesReader;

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
                    $messages = $response->getThreads();
                    $pageToken = $response->getNextPageToken();
                }
            } catch (Exception $e) {
                echo 'An error occurred: ' . $e->getMessage();
            }
        } while ($pageToken);

        return array_column($messages, 'id');
    }

    public function save(string $threadId, array $additionalData = [])
    {
        $companiesReader = new CompaniesReader();
        $companies = $companiesReader->Read();
        $company = $companies[$this->company->getValue()];


        $dataParameters = array_merge($additionalData, [
            'id' => $threadId,
            'companyid' => $company
        ]);

        return $this->database->insert(
            'gmail_msgs',
            $dataParameters

        )->rowCount() !== 0 ? true : false;
    }
}
