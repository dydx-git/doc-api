<?php

use Readers\CompaniesReader;

class GmailMessagesHelper extends GmailClientHelper
{
    protected function listIds(string $userId, string $query, bool $includeMsgIdGroupByThreadId = false)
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
                    $messages = array_merge($messages, $response->getMessages());
                    $pageToken = $response->getNextPageToken();
                }
            } catch (Exception $e) {
                echo 'An error occurred: ' . $e->getMessage();
            }
        } while ($pageToken);

        if ($includeMsgIdGroupByThreadId) {
            $result = [];
            foreach ($messages as $msg) {
                $result[$msg['threadId']][] = $msg['id'];
            }
            return $result;
        }

        return array_column($messages, 'id');
    }

    public function save(array $data)
    {
        // $data format should be:
        // ['id' => $messageId, 'threadid' => $threadId]
        $query = 'INSERT IGNORE INTO <gmail_msgs> (<id>, <threadid>, <date>) VALUES (:id, :threadid, :date)';
        return $this->database->query($query, $data)->rowCount() !== 0 ? true : false;
    }
}
