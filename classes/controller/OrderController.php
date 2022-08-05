<?php

namespace Controller;

use auth\Login;
use CaseFixer;
use DateTime;
use enums\Company;
use enums\OrderApprovalStatus;
use enums\OrderSendDirection;
use enums\OrderStatus;
use enums\UserEmailProcessMode;
use GmailAuthenticator;
use Mailer\OrderMailer;
use Mailer\VendorMailer;
use Medoo\Medoo;
use Readers\AttachmentsReader;
use Readers\ClientsReader;
use Readers\OrdersReader;
use Readers\VendorsReader;
use UploadHandler;
use utilities\SerialRanker;
use Writers\OrdersWriter;

class OrderController extends Controller
{
    public function readAction($id = '', $idparent = '')
    {
        $ordersReader = new OrdersReader();

        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post) {
            http_response_code(405);
            return false;
        }

        if (array_key_exists('doUpdate', $post) && (bool) $post['doUpdate']) {
            $result = ('all' == $id)
                ? $ordersReader->Read(true)
                : $ordersReader->Read(false);
            $result ? http_response_code(200) : http_response_code(500);
            echo json_encode($result);
            return true;
        }

        if (array_key_exists('date', $post)) {
            $lastFetched = new DateTime($post['date']);
        } else {
            $lastFetched = new DateTime('-1 week');
        }

        if (!$ordersReader->shouldRead($lastFetched)) {
            http_response_code(204);
            return false;
        }

        $result = ('all' == $id)
            ? $ordersReader->Read(true)
            : $ordersReader->Read(false);
        $result ? http_response_code(200) : http_response_code(500);
        echo json_encode($result);
        return true;
    }

    public function readApprovalPendingCountAction(): int
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $reader = new OrdersReader();
        $auth = new Login();

        if (array_key_exists('date', $post))
            $lastFetched = new DateTime($post['date']);
        else
            $lastFetched = new DateTime('-1 week');

        if (!$reader->shouldRead($lastFetched)) {
            http_response_code(204);
            return false;
        }

        $pendingDesignsForApproval = $reader->readPendingDesigns($auth->getCurrentEmployeeId(), true);
        echo count($pendingDesignsForApproval);
        return count($pendingDesignsForApproval);
    }

    public function createAndEmailAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        if (!$post) {
            http_response_code(405);
            return false;
        }
        $mailer = new OrderMailer();

        if (ob_get_level() == 0) {
            ob_start();
        }
        $post['id'] = $this->createAction($post);
        ob_end_flush();

        session_write_close();

        $reader = new AttachmentsReader();
        $post['attachmentNames'] = array_unique($post['attachmentNames']);
        $attachmentsAfterIORead = $reader->Read($post['uuid'], $post['attachmentNames']);
        if ($post['isOrderFetchedFromServer'] && count($attachmentsAfterIORead) < count($post['attachmentNames'])) {
            if ($post['companyid']) {
                $company = new Company((int)$post['companyid']);
            } else {
                $companyId = $this->database->select('client', ['companyid'], ['id' => $post['clientid']])['companyid'];
                $company = new Company((int)reset($companyId));
            }
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getThreadsHelper();
            $gmail->writeMailAttachmentsToDisk([$post['uuid']], __DIR__ . "/../../.tmp", UserEmailProcessMode::EXCEPTME(), OrderSendDirection::BACKWARD(), false, false);
        }

        $post['attachments'] = $reader->Read($post['uuid'], $post['attachmentNames']);

        $post["emailBody"] = $post["emailBody"] ?? "";

        $this->database->update('design', [
            'bwd_threadid' => $post['bwd_threadid'] ? $post['bwd_threadid'] : $post['uuid'],
            'bwd_msgid' => $post['uuid'] ? (substr_count($post['uuid'], '-') > 0 ? $post['bwd_threadid'] : $post['uuid']) : $post['bwd_threadid']
        ], ['id' => $post['id']]);

        return $mailer->send(OrderSendDirection::FORWARD()->getValue(), $post);
    }

    public function markCompleteAndEmailAction(array $post = null)
    {
        if (!$post) $post = json_decode(file_get_contents('php://input'), true);
        if (!$post) {
            http_response_code(405);
            return false;
        }
        $mailer = new OrderMailer();

        if (ob_get_level() == 0) {
            ob_start();
        }
        $writer = new OrdersWriter();
        $revisionController = new RevisionController();

        $designId = $post['id'] ?? $post['designid'];
        $writer->markDesignComplete($designId);
        $revisionController->markRevisionCompleteAction($designId);

        echo json_encode("true");
        ob_flush();
        flush();
        ob_end_flush();

        $reader = new AttachmentsReader();
        $uuid = $post['uuid'] ?? $post['fwd_threadid'];
        $attachments = $reader->ReadForward($uuid);
        $attachmentNames = $post["bwdAttachmentNames"] ?? $post["attachmentNames"];
        $post['attachments'] = [];

        foreach ($attachments as $key => $value) {
            foreach ($value as $idx => $attachment) {
                if (isset($attachmentNames[$key][$attachment['id']])) {
                    $attachment["name"] = $attachmentNames[$key][$attachment['id']];
                    $post['attachments'][] = $attachment;
                }
            }
        }

        $post["emailBody"] = $post["emailBody"] ? $post["emailBody"] : "Please find your completed design attached.";

        return $mailer->send(OrderSendDirection::BACKWARD()->getValue(), $post);
    }

    public function handleOrderNotesAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        if (!$post || !$post['notes']) {
            http_response_code(405);
            return false;
        }

        $ordersReader = new OrdersReader();
        $revisionNotes = $ordersReader->getLatestRevisionNotes((int)$post['id']);

        if (!trim($post['notes']) || strlen($post['notes']) < 5) $post['notes'] = null;

        if ($revisionNotes) {
            $this->database->update('revision', ['notes' => $post['notes']], ['id' => $revisionNotes['id']]);
        } else {
            $this->database->update('design', ['notes' => $post['notes']], ['id' => $post['id']]);
        }

        echo json_encode('true');
        return true;
    }

    public function forceSuggestAction($id)
    {
        session_write_close();

        $company = new Company(0);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        $threadId = $this->database->select('design', [
            'fwd_threadid'
        ], ['id' => $id]);

        $result = $gmail->writeMailAttachmentsToDisk([$id => reset($threadId)['fwd_threadid']], __DIR__ . "/../../.tmp", UserEmailProcessMode::EXCEPTME(), OrderSendDirection::FORWARD(), true);
        if ($result) {
            $this->database->update('design', ['ssc' => OrderStatus::DONE()->getValue()], ['id' => $id]);
            echo json_encode("attachments saved");
            return true;
        }
        echo json_encode("");
        return false;
    }

    public function getAttachmentPreviewAction($uuid)
    {
        $reader = new AttachmentsReader();

        $attachments = $reader->Read($uuid, [], true);
        echo json_encode($attachments);

        return true;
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

    public function getDesignBackwardEmailContentAction(int $id)
    {
        if (!$id) {
            http_response_code(405);
            return false;
        }
        $ordersReader = new OrdersReader();
        $orderData = $ordersReader->readOrderById($id);
        if ($orderData['ssc'] != OrderStatus::DONE()->getValue()) {
            http_response_code(405);
            return false;
        }
        if (!$orderData['bwd_threadid']) {
            http_response_code(404);
            return false;
        }

        $attachmentsReader = new AttachmentsReader();
        $attachments = $attachmentsReader->ReadForward($orderData['fwd_threadid']);

        foreach ($attachments as $uuid => $attachment) {
            $attachmentNameById = array_column($attachment, "name", "id");
            if ($attachmentNameById) $orderData['attachmentNames'][$uuid] = $attachmentNameById;
        }

        $orderData['email'] = array_values(array_unique(array_merge(array_filter([$attachmentsReader->readAdditionalInfo($orderData['bwd_threadid'])]), $orderData['email'])));

        $orderData['notes'] = $ordersReader->getLatestNotes($id);

        $mailer = new OrderMailer();
        $orderData['emailBody'] = $mailer->prepareEmailBody($orderData);
        $orderData['emailSubject'] = $mailer->getSubjectLine($orderData['name'], OrderSendDirection::BACKWARD());

        $clientsReader = new ClientsReader();
        $orderData['isClientDefaulter'] = $clientsReader->isClientDefaulter($orderData['clientid']);

        $revFwdMsgId = $ordersReader->getLatestPendingRevisionFwdMsgIds([$id]);
        $revisionOnFwdMsgId = array_key_exists($id, $revFwdMsgId) ? reset($revFwdMsgId[$id]) : null;

        $orderData['revFwdMsgId'] = $revisionOnFwdMsgId;

        echo json_encode($orderData);
        return $orderData;
    }

    public function createAction($post)
    {
        if (!is_array($post) || count($post) == 0) {
            $post = json_decode(file_get_contents('php://input'), true);
        }

        if (!isset($post['name'], $post['clientid'], $post['vendorid'], $post['rush'], $post['price'])) {
            http_response_code(400);
            echo json_encode("some required parameters are missing.\r\nRequest not completed");
            return false;
        }

        $designsRanker = new SerialRanker();
        $serialToAddAfter = $designsRanker->findLowestPendingDesignSerial() - $designsRanker->designsWithLowestPendingDesignSerial;

        $rushValue = $post["superRush"] ? $post['rush'] + 1 : $post['rush'];
        $result = $this->database->insert(
            'design',
            [
                'name' => CaseFixer::fix($post['name']),
                'clientid' => $post['clientid'],
                'vendorid' => $post['vendorid'],
                'date' => (new DateTime())->format('Y-m-d H:i:s'),
                'rush' => (string)$rushValue,
                'price' => $post['price'],
                'serial' => (int)$serialToAddAfter,
                'fwd_threadid' => isset($post['msgId']) && $post['msgId'] ? $post['msgId'] : null
            ]
        )->rowCount() !== 0 ? true : false;

        $result ? http_response_code(201) : http_response_code(500);
        echo json_encode($result);
        ob_flush();
        flush();
        return $this->database->id();
    }

    public function updateAction()
    {
        if (ob_get_level() == 0) ob_start();
        ob_flush();

        $post = json_decode(file_get_contents('php://input'), true);

        $date = (new DateTime($post['date']))->format('Y-m-d H:i:s');

        $pricePTS = null;
        if ($post['isPPTPrice'] == true) {
            $pricePTS = $this->database->select('client', 'pptprice', ['id' => $post['clientid']]);
            $pricePTS = reset($pricePTS);
        }
        $rushValue = $post["superRush"] ? $post['rush'] + 1 : $post['rush'];

        $oldVendorId = $this->database->select('design', 'vendorid', ['id' => $post['id']]);
        $oldVendorId = reset($oldVendorId);

        $result = $this->database->update(
            'design',
            [
                'name' => $post['name'],
                'clientid' => $post['clientid'],
                'vendorid' => $post['vendorid'],
                'date' => $date,
                'price' => $post['isPPTPrice'] && $pricePTS ? $pricePTS * $post['price'] / 1000 : $post['price'],
                'rush' => (string)$rushValue,
                'pct_paid' => $post['pctAmountPaid']
            ],
            [
                'id' => $post['id']
            ]
        );

        $result ? http_response_code(201) : http_response_code(500);
        echo json_encode($result);

        if (!boolval($post['sendMailToVendor']) || $oldVendorId == $post['vendorid']) return $result;

        ob_flush();
        flush();
        ob_end_flush();

        session_write_close();

        $gmail = new GmailAuthenticator(new Company(0));
        $gmail = $gmail->getMessagesHelper();

        $fwdThreadId = $this->database->select('design', 'fwd_threadid', ['id' => $post['id']]);

        if (!$fwdThreadId) return false;

        $vendorDetails = $this->database->select('vendor', ['id' => ['name', 'email']], ['id' => [$oldVendorId, $post['vendorid']]]);

        $fwdThreadId = reset($fwdThreadId);
        $threadMessages = ($gmail->getThread($fwdThreadId))->getMessages();

        $firstMessageId = reset($threadMessages)->getId();
        $lastMessageId = end($threadMessages)->getId();

        $oldVendorDetails = $vendorDetails[$oldVendorId];
        $newVendorDetails = $vendorDetails[$post['vendorid']];

        $subjectLine = 'CANCEL DESIGN: ' . $post['name'];
        $gmail->sendEmail(
            [
                'name' => $oldVendorDetails['name'],
                'email' => $oldVendorDetails['email']
            ],
            $fwdThreadId ?
                [
                    'content' => $subjectLine,
                    'threadId' => $fwdThreadId,
                    'messageId' => $lastMessageId
                ] : $subjectLine,
            "CANCEL"
        );

        $send = $gmail->forwardEmail([
            'name' => $newVendorDetails['name'],
            'email' => $newVendorDetails['email']
        ], $firstMessageId);

        if (!$send) error_log("Something went wrong internally while forwarding: " . var_dump($send));
    }

    public function findDuplicateAction()
    {
        $fortyDaysAgo = new DateTime('-40 days');
        $now = new DateTime();

        $duplicates = $this->database->select(
            'design(mto)',
            [
                'name',
            ],
            Medoo::raw(
                'WHERE
                EXISTS (
                  SELECT
                    1
                  FROM
                    `design` mti
                  WHERE
                    mti.`name` = mto.`name`
                    AND mti.`clientid` = mto.`clientid`
                  LIMIT
                    1, 1
                )
                AND (`date` BETWEEN :baseDate AND :headDate)',
                [
                    ':baseDate' => $fortyDaysAgo->format('Y-m-d'),
                    ':headDate' => $now->format('Y-m-d'),
                ]
            )
        );
        $duplicates = array_unique(array_column($duplicates, 'name'));

        echo json_encode($duplicates);
    }

    public function deleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (ob_get_level() == 0) ob_start();
        ob_flush();

        $designDetails = $this->database->select(
            'design',
            [
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'fwd_threadid',
                'vendor.email(email)',
                'vendor.name(name)',
                'design.name(designname)'
            ],
            [
                'design.id' => $post['id']
            ]
        );

        $designDetails = reset($designDetails);
        $designName = $designDetails['designname'];

        $result = $this->database->delete('design', ['id' => $post['id']])->rowCount() !== 0 ? true : false;

        $result ? http_response_code(200) : http_response_code(500);
        echo json_encode($result);

        ob_flush();
        flush();
        ob_end_flush();

        session_write_close();

        $gmail = new GmailAuthenticator(new Company(0));
        $gmail = $gmail->getThreadsHelper();
        $threadId = $designDetails['fwd_threadid'];
        $threadMessages = ($gmail->getThread($threadId))->getMessages();
        $lastMessageId = end($threadMessages)->getId();
        $subjectLine = "Cancel design: $designName";

        $gmail->sendEmail(
            [
                'name' => $designDetails['name'],
                'email' => $designDetails['email'],
            ],
            $threadId ?
                [
                    'content' => $subjectLine,
                    'threadId' => $threadId,
                    'messageId' => $lastMessageId
                ] : $subjectLine,
            "Design cancelled by client.",
        );
    }

    public function toggleStatusAction(string $id = '')
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if ($id == 'revision') {
            $tableName = 'revision';
            $columnName = 'designid';
            $additionalClause = " ORDER BY id DESC LIMIT 1";
        } else {
            $tableName = 'design';
            $columnName = 'id';
            $additionalClause = "";
        }
        $result = $this->database->query(
            "UPDATE `$tableName` SET `status` = IF(`status` = 1, 0, 1) WHERE `$columnName` = :id" . $additionalClause,
            [
                ':id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        $result ? http_response_code(200) : http_response_code(500);
        echo json_encode($result);
    }

    public function markDesignCompleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $writer = new OrdersWriter();

        $revisionController = new RevisionController();
        $revisionController->markRevisionCompleteAction($post['id']);
        $writer = new OrdersWriter();
        $writer->markDesignComplete($post['id']);
        $writer->resetDesignSuggestionBit($post['id']);
    }

    public function reorderAction(string $emailVendor = null)
    {
        $emailVendor = json_decode($emailVendor);
        $post = json_decode(file_get_contents('php://input'), true);

        if (ob_get_level() == 0) ob_start();
        ob_flush();

        $designsRanker = new SerialRanker();
        $serialToPutAbove = $designsRanker->findHighestPendingDesignSerial();

        foreach ($post as $data) {
            $newSerial = (int)$serialToPutAbove + $data['serial'];
            $postedSortedSerial[] = $newSerial;
            $result[] = $this->database->update(
                'design',
                [
                    'serial' => $newSerial
                ],
                [
                    'id' => (int)$data['id']
                ]
            )->rowCount() !== 0 ? true : false;
        }

        $result = $this->database->select(
            'design',
            [
                'serial'
            ],
            [
                'LIMIT' => count($post),
                'ORDER' => ['serial' => 'DESC']
            ]
        );
        $fetchedSortedSerial = array_column($result, 'serial');
        sort($postedSortedSerial);
        sort($fetchedSortedSerial);
        if ($postedSortedSerial == $fetchedSortedSerial) {
            http_response_code(201);
        } else {
            $this->resetDesignOrder() ? http_response_code(205) : http_response_code(500);
        }
        ob_flush();
        flush();
        ob_end_flush();

        session_write_close();

        if (!$emailVendor) return false;

        $mailer = new VendorMailer($post);
        $mailer->setEmailBodyByVendor();
        $mailer->sendAll();
    }

    private function resetDesignOrder()
    {
        return $this->database->query('UPDATE `design` SET `serial` = `id`')->rowCount() !== 0 ? true : false;
    }

    public function toggleReorderAction()
    {
        return $this->database->query('REPLACE INTO `logs` (`id`, `table_name`, `status`) VALUES (2, `design`, IF(`status` = 1, 0, 1))')->rowCount() !== 0 ? true : false;
    }

    public function toggleApprovalAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $orderId = $post['id'];
        $currentStatus = $post['currentStatus'];

        if (!$orderId) {
            http_response_code(400);
            return false;
        }

        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();
        $username = $auth->get_username();
        $approvedBy = $employeeId;

        switch ($currentStatus) {
            case 'Approval Pending':
                break;
            case 'Approved':
                $approvedBy = OrderApprovalStatus::DECLINE()->getValue();
                (new RevisionController())->createAction([
                    'desc' => "Revision suggested by $username",
                    'designid' => $orderId
                ], false);
                break;
            case 'Revision Approval':
                $approvedBy = OrderApprovalStatus::RESET()->getValue();
                break;

            default:
                break;
        }

        $this->database->update('design', [
            'approved_by' => $approvedBy
        ], ['id' => $orderId])->rowCount() > 0 ? http_response_code(200) : http_response_code(500);
    }

    public function employeePendingReadAction()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $result = (new OrdersReader())->readPendingDesigns($employeeId);

        echo json_encode($result);
    }
}
