<?php

namespace Controller;

use DateTime;
use enums\Company;
use enums\UserEmailProcessMode;
use GmailAuthenticator;
use Readers\OrdersReader;
use Writers\OrdersWriter;

class RevisionController extends Controller
{
    public function createAction(array $post = null)
    {
        if (!$post) $post = json_decode(file_get_contents('php://input'), true);

        $orderId = $post['designid'];

        if (!$orderId) {
            http_response_code(400);
            return false;
        }

        $lastMessageId = null;
        try {
            $gmail = new GmailAuthenticator(new Company(0));
            $gmail = $gmail->getThreadsHelper();

            $threadId = $this->database->select('design', 'fwd_threadid', ['id' => $orderId]);
            $lastMessageId = null;
            if (array_filter($threadId)) {
                $threadId = reset($threadId);
                $threadMessages = ($gmail->getThread($threadId))->getMessages();
                $threadMessages = array_reverse($threadMessages);
                foreach ($threadMessages as $message) {
                    $messageId = $message->getId();
                    $msg = $gmail->getMessageDetails($messageId, UserEmailProcessMode::EXCEPTME(), [], true);
                    if ($msg && $gmail->isDesignComplete(array_column($msg['attachments'], 'filename'))) {
                        $lastMessageId = $messageId;
                        break;
                    }
                }
                $lastMessageId = $lastMessageId ?? reset($threadMessages)->getId();
            }
        } catch (\Throwable $th) {
            error_log($th->getMessage());
        }

        $result = $this->database->insert('revision', [
            'description' => $post['desc'],
            'date' => (new DateTime())->format('Y-m-d H:i:s'),
            'designid' => $orderId,
            'fwd_msgid' => $lastMessageId
        ])->rowCount() !== 0 ? true : false;


        $writer = new OrdersWriter();
        $result and $writer->markDesignComplete($post['designid']);
        $result and $writer->resetDesignSuggestionBit($post['designid']);

        $result ? http_response_code(201) : http_response_code(500);
        echo json_encode($result);
    }

    public function readAction($id = '')
    {
        $revisions = $this->database->select(
            'revision',
            [
                'id',
                'description(desc)',
                'date'
            ],
            [
                'designid' => $id
            ]
        );

        echo json_encode($revisions);
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!trim($post['desc'])) {
            return $this->delete($post['id']);
        }

        $this->database->update('revision', [
            'description' => $post['desc']
        ], [
            'id' => $post['id']
        ]);
    }

    private function delete(int $id)
    {
        $this->database->delete('revision', [
            'id' => $id
        ]);
    }

    public function markRevisionCompleteAction($designId)
    {
        return $this->database->query(
            "UPDATE `revision` SET `status` = 1 WHERE `designid` = :id ORDER BY id DESC LIMIT 1",
            [
                ':id' => $designId
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
