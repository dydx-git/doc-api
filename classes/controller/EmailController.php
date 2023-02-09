<?php

namespace Controller;

use AttachmentPreviewAction;
use DateTime;
use enums\Company;
use enums\OrderSendDirection;
use enums\UserEmailProcessMode;
use Exception;
use GmailAuthenticator;
use Mailer\EmailTemplateMailer;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\CompaniesReader;
use Readers\EmailTemplatesReader;
use Readers\OrdersReader;
use ReminderMailer;
use SplFileInfo;
use ThumbnailGenerator;
use UploadAction;
use utilities\WorkTimeCalculator;
use Writers\EmailTemplatesWriter;

class EmailController extends Controller
{
    use UploadAction;
    use AttachmentPreviewAction;

    protected Medoo $database;
    private $targetFolder = __DIR__ . "/../../.emails";

    public function readAction($id = null)
    {
        $templatesReader = new EmailTemplatesReader();
        echo json_encode($templatesReader->read($id), JSON_NUMERIC_CHECK);
    }

    public function uploadAction()
    {
        $targetFolder = $this->targetFolder;
        $this->Upload($targetFolder);
        $thumbnailGenerator = new ThumbnailGenerator();
        $file = $_FILES['file'];
        if ($file['name'] && $_POST['guid']) {
            $targetPath = $targetFolder . DIRECTORY_SEPARATOR . $_POST['guid'] . DIRECTORY_SEPARATOR;
            $thumbnailGenerator->generate($targetPath . DIRECTORY_SEPARATOR . $file['name'], 100, 100, $targetPath . DIRECTORY_SEPARATOR . "_thumb_" . $file['name'] . ".jpg");
        }
    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post) {
            echo json_encode(false);
            return false;
        }

        $templatesWriter = new EmailTemplatesWriter();
        $templatesWriter->Write($post['title'], $post['content'], $post['parentId']);
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post || !$post['id']) {
            echo json_encode(false);
            return false;
        }

        $templatesWriter = new EmailTemplatesWriter();
        $result = $templatesWriter->Update($post['id'], $post['title'], $post['content']);
        $result ? http_response_code(200) : http_response_code(401);
        echo json_encode($result);
    }

    public function getAttachmentPreviewAction($uuid)
    {
        $this->PreviewAttachment($uuid, $this->targetFolder);
    }

    public function sendRushOrders()
    {
        $reader = new OrdersReader();
        $rushOrders = $reader->readSuperRushOrders(true);

        if (!$rushOrders) {
            return false;
        }

        $controller = new OrderController();
        foreach ($rushOrders as $order) {
            $data = $controller->getDesignBackwardEmailContentAction($order['id']);
            error_log("Found super rush order: " . $order['id']);
            if ($data && !$data['isClientDefaulter']) {
                $controller->markCompleteAndEmailAction($data);
            }
        }
    }

    public function collectGmailMessagesAction()
    {
        $result = $this->database->select('company', 'id', ['id[!]' => Company::ALIKHAN()->getValue()]);
        $now = new DateTime();
        $now = $now->format("Y-m-d H:i:s");
        $aWeekAgo = new DateTime('-1 week');
        $aWeekAgo = $aWeekAgo->format('Y-m-d H:i:s');
        $monthStartDate = WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime']->format('Y-m');
        foreach ($result as $companyId) {
            $company = new Company((int)$companyId);
            $gmail = new GmailAuthenticator($company);
            $threadsHelper = $gmail->getThreadsHelper();
            $messagesHelper = $gmail->getMessagesHelper();

            $messagesSinceLastWeek = $this->database->count('gmail_msgs', [
                'date[<>]' => [
                    $aWeekAgo,
                    $now
                ]
            ]);

            // assuming that we receive atleast 100 emails in total
            // from all companies in a week
            if ($messagesSinceLastWeek > 100) {
                $endTime = new DateTime('+1 day');
                $baseTime = new DateTime('-1 week');
                $relevantThreads = $threadsHelper->readAllWithinARange(['baseTime' => $baseTime, 'endTime' => $endTime]);
                echo json_encode("reading email messages from $aWeekAgo to $now </br>");
            } else {
                $relevantThreads = $threadsHelper->readAllWithinARange();
                echo json_encode("reading email messages for the month </br>");
            }

            foreach ($relevantThreads as $threadId) {
                $isThreadSaved = $threadsHelper->save($threadId);
                if (!$isThreadSaved) {
                    continue;
                }
                $threadMessages = $threadsHelper->getThread($threadId);
                foreach ($threadMessages as $message) {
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

    public function checkCompletedForwardDesigns()
    {
        $company = new Company(0);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        return $gmail->savePendingMailAttachments(OrderSendDirection::FORWARD(), __DIR__ . "/../../.tmp");
    }

    public function labelUnRepliedEmails()
    {
        $reader = new CompaniesReader();
        $companyIds = array_column($reader->read(), 'id');

        foreach ($companyIds as $companyId) {
            $company = new Company((int)$companyId);
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getThreadsHelper();
            $threadIds = $gmail->readUnRepliedEmails();
            $label = $gmail->createNotRepliedLabel();
            foreach ($threadIds as $threadId) {
                $gmail->addLabel($label->getId(), $threadId);
                $gmail->markThreadAsUnRead($threadId);
            }
        }
    }

    public function sendRushOrdersReminder()
    {
        $reminderMailer = new ReminderMailer();

        return $reminderMailer->sendRushOrdersReminder();
    }

    public function sendScheduledEmails(): bool
    {
        $mailer = new EmailTemplateMailer();
        return $mailer->send();
    }

    public function checkCompletedForwardDesignsAction()
    {
        session_write_close();

        $tempUploadDirectory = new SplFileInfo(__DIR__ . "/../../.tmp");
        $lastModifiedTime = new DateTime(date('Y-m-d H:i:s', $tempUploadDirectory->getMTime()));
        $now = new DateTime();
        $minuteDiff = abs($now->getTimestamp() - $lastModifiedTime->getTimestamp()) / 60;
        if ($minuteDiff < 5) {
            return false;
        }
        $this->checkCompletedForwardDesigns();

        return true;
    }

    public function verifyDesignEntriesAction(): bool
    {
        try {
            $result = $this->database->select('company', 'id', ['id[!]' => Company::ALIKHAN()->getValue()]);
            foreach ($result as $companyId) {
                $company = new Company((int)$companyId);
                $gmail = new GmailAuthenticator($company);
                $gmail = $gmail->getMessagesHelper();
                $gmail->verifyDesignEntry();
            }
        } catch (Exception $ex) {
            error_log($ex->getMessage());
            return false;
        }

        return true;
    }

    public function readDesignEmailVerificationReportAction(string $companyName = '')
    {
        $companyNameToCompanyId = [
            'bww' => 2,
            'itec' => 1,
            'thread' => 3
        ];
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth();
        $result = $this->database->select(
            'gmail_threads',
            [
                '[><]design' => ['email_match' => 'id'],
                '[><]client' => ['design.clientid' => 'id'],
                '[><]gmail_msgs' => ['id' => 'threadid']
            ],
            [
                'gmail_threads.id(id)',
                'design.name(designname)',
                'doc_match(emailname)',
                'client.name(clientname)',
                'design.price(price)',
                'design.date(designdate)',
                'gmail_msgs.date(emaildate)'
            ],
            [
                'gmail_threads.companyid' => $companyNameToCompanyId[$companyName],
                'is_processed' => 1,
                'design.date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d 00:00:01'),
                    $dateRange['endTime']->format('Y-m-d 23:59:s')
                ],
                'GROUP' => ['designname', 'emailname'],
                'ORDER' => ['design.date' => 'DESC']
            ]
        );

        echo json_encode($result);
    }

    public function labelUnmatchedEmailsAction(string $companyId)
    {
        session_write_close();
        http_response_code(200);

        $companyShorthandToId = [
            'bww' => 2,
            'itec' => 1,
            'thread' => 3
        ];
        $companyId = $companyShorthandToId[$companyId];
        $company = new Company((int)$companyId);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        $currentUnmatchedLabel = 'unmatched: ' . (WorkTimeCalculator::getStartAndEndDateForMonth()['baseTime'])->format('M Y');
        $labelsData = $gmail->readLabels();
        $relevantLabelId = array_search($currentUnmatchedLabel, $labelsData);
        if (!$relevantLabelId) {
            $relevantLabelId = $gmail->createUnmatchedLabel()->getId();
        }

        $relevantThreadIds = $gmail->getLocalSavedProcessedUnmatchedThreadsIds();
        foreach ($relevantThreadIds as $threadId) {
            $gmail->addLabel($relevantLabelId, $threadId);
        }
    }

    public function markDesignVerificationIncorrectAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->database->update(
            'gmail_threads',
            [
                'email_match' => null
            ],
            [
                'id' => $post['id']
            ]
        );
        $result ? http_response_code(200) : http_response_code(500);
        echo json_encode($result);
    }

    public function sendReminderEmailsAction()
    {
        $reminderMailer = new ReminderMailer();

        return $reminderMailer->send();
    }

    public function authAction(int $id)
    {
        $company = new Company($id);
        $gmail = new GmailAuthenticator($company);
        if ($gmail) {
            $gmail = $gmail->getMessagesHelper();
            echo json_encode($gmail->readUserEmailInfo());
            return true;
        }
        echo "<br> An error occured";
        return false;
    }

    public function rfcAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $company = new Company((int)$post['id']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();
        $msgIdByThreadIdPair = $gmail->readByRFCId(urldecode($post['rfcId']));
        $msgId = reset($msgIdByThreadIdPair);
        $threadId = array_key_first($msgIdByThreadIdPair);

        $msg = null;

        if ($msgIdByThreadIdPair) {
            foreach ($msgId as $id) {
                $msg = $gmail->getMessageDetails($id, UserEmailProcessMode::EXCEPTME());

                $reader = new ClientsReader();
                if (!$msg) {
                    continue;
                }
                $msg['bwd_threadId'] = $threadId;
                $msg['bwd_msgId'] = $id;
                $clientId = $reader->getClientIdByEmail($msg['email']);
                if ($clientId) {
                    $msg['clientid'] = $clientId;
                }
                $parsedMsgBody = explode("thank", $msg['body'], 2);
                $msg['body'] = preg_replace("/<img[^>]+\>/i", "", reset($parsedMsgBody));
                $msg['attachments'] = array_column($msg['attachments'], 'filename');
                break;
            }
            if (!$msg) {
                http_response_code(500);
                echo json_encode(['error' => 'email is probably from us']);
                return false;
            }
        }
        http_response_code(200);
        echo $msg ? json_encode($msg) : json_encode([]);
    }

    public function sendAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $templatesMailer = new EmailTemplateMailer();
        $variables = [];
        foreach ($post['variables'] as $variable) {
            $variables[$variable['raw']]['key'] = $variable['key'];
            $variables[$variable['raw']]['value'] = $variable['value'];
        }
        $templatesMailer->send($post['templateId'], $post['email'], $variables);
    }

    public function downloadEmailAttachmentsAction(int $companyId, string $id)
    {
        $company = new Company($companyId);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        if ($gmail->writeMailAttachmentsToDisk([$id], __DIR__ . "/../../.tmp", UserEmailProcessMode::EXCEPTME(), OrderSendDirection::BACKWARD(), false, false)) {
            echo json_encode(true);
            return true;
        }
        echo json_encode("");
    }
}
