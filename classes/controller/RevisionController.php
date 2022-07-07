<?php

namespace Controller;

use DateTime;
use enums\Company;
use enums\UserEmailProcessMode;
use GmailAuthenticator;
use Readers\AttachmentsReader;
use Readers\OrdersReader;
use UploadHandler;
use Writers\OrdersWriter;

class RevisionController extends Controller
{
    public function createAction(array $post = null, bool $sendEmail = null)
    {
        if (!$post) $post = json_decode(file_get_contents('php://input'), true);
        if (is_null($sendEmail)) $sendEmail = true;

        $orderId = $post['designid'];

        if (!$orderId) {
            http_response_code(400);
            return false;
        }

        $attachments = [];
        if ($post['uuid']) {
            $attachmentsReader = new AttachmentsReader();
            $attachments = $attachmentsReader->Read($post['uuid']);
        }

        try {
            $gmail = new GmailAuthenticator(new Company(0));
            $gmail = $gmail->getThreadsHelper();

            $designInfo = $this->database->select(
                'design',
                [
                    '[>]vendor' => ['vendorid' => 'id']
                ],
                [
                    'design.id',
                    'design.name(designname)',
                    'fwd_threadid',
                    'vendor.email(email)',
                    'vendor.name(name)'
                ],
                ['design.id' => $orderId]
            );
            $designInfo = reset($designInfo);

            $lastMessageId = null;
            $threadId = $designInfo['fwd_threadid'];

            if ($threadId) {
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

            if ($sendEmail) {
                $gmail->sendEmail(
                    [
                        'name' => $designInfo['name'],
                        'email' => $designInfo['email']
                    ],
                    [
                        'threadId' => $threadId,
                        'messageId' => $lastMessageId,
                        'content' => "Edit: " . $designInfo['designname'],
                    ],
                    $post['desc'],
                    $attachments
                );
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

    public function uploadAction()
    {
        $uploader = new UploadHandler();
        $uploader->sizeLimit = 26214400; // 25MB
        $result = false;
        $method = $_SERVER["REQUEST_METHOD"];
        if ($method == "POST") {
            $result = $uploader->handleUpload(__DIR__ . "/../../.tmp");
            if ($_POST['partIndex'] === $_POST['totalParts'] && $_POST['totalParts'] > 1) {
                $result = $uploader->combineChunks(__DIR__ . "/../../.tmp");
            }

            $result["uploadName"] = $uploader->getUploadName();
        }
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

        if (!trim($post['desc']) || strlen(str_replace(trim($post['desc']), "", " ")) < 1) {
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
