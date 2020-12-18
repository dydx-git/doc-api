<?php

use Readers\CompaniesReader;

class GmailMessagesHelper extends GmailClientHelper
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
                $response = $this->service->users_messages->listUsersMessages($userId, $opt_param);

                if ($response->getMessages()) {
                    $messages = $response->getMessages();
                    $pageToken = $response->getNextPageToken();
                }
            } catch (Exception $e) {
                echo 'An error occurred: ' . $e->getMessage();
            }
        } while ($pageToken);

        return array_column($messages, 'id');
    }

    public function save(string $messageId, string $threadId)
    {
        $companiesReader = new CompaniesReader();
        $companies = $companiesReader->Read();
        $company = $companies[$this->company->getValue()];

        return $this->database->insert(
            'gmail_msgs',
            [
                'id' => $messageId,
                'threadid' => $threadId,
                'companyid' => $company
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
