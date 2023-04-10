<?php

namespace Mailer;

use DateTime;
use enums\Company;
use enums\OrderSendDirection;
use enums\OrderSendStatus;
use enums\OrderStatus;
use GmailAuthenticator;
use Google_Service_Gmail_Message;
use Readers\CompaniesReader;
use Throwable;
use Twig;
use Twig\Extension\DebugExtension;

class OrderMailer extends Mailer
{
    private int $attempts = 0;

    public function send(int $direction, array $data = null): bool
    {
        if (!$data) {
            return false;
        }
        $direction = new OrderSendDirection($direction);
        $send = null;
        try {
            if ($direction->getValue() === OrderSendDirection::FORWARD()->getValue()) {
                $vendorData = $this->database->select('vendor', ['email', 'name', 'deptid'], ['id' => $data['vendorid']]);
                $vendorData = reset($vendorData);
                $clientData = $this->database->select('client', ['order_notes(notes)'], ['id' => $data['clientid']]);
                $clientData = reset($clientData);

                $subjectAddendum = trim($data['emailSubjectAddendum']) == '--' ? '' : $data['emailSubjectAddendum'] . $clientData['notes'];

                $company = new Company(0); // forward will always send from alikhan
                $gmail = new GmailAuthenticator($company);
                $gmail = $gmail->getMessagesHelper();
                $send = $gmail->sendEmail(
                    [
                        'name' => $vendorData['name'],
                        'email' => $vendorData['email']
                    ],
                    $this->getSubjectLine($data['name'], $direction, $subjectAddendum),
                    $data['emailBody'],
                    $data['attachments']
                );

                $this->saveForClassification(
                    $data['bwd_threadid'],
                    $data['uuid'],
                    $vendorData['deptid'],
                    [
                        'body' => $data['emailBody'],
                        'attachments' => $data['attachments'],
                        'subject' => $data['emailSubject'] ?? "Unknown/null"
                    ]);
            } else {
                $clientData = $this->database->select('client', ['name', 'email', 'companyid'], ['id' => $data['clientid']]);
                $clientData = reset($clientData);
                $threadIds = $this->database->select('design', ['bwd_threadid', 'bwd_msgid', 'fwd_threadid'], ['id' => $data['id'] ?? $data['designid']]);
                $threadIds = reset($threadIds);

                if (isset($data['clientEmails'])) {
                    $clientData['email'] = $data['clientEmails'];
                }

                $company = new Company((int)$clientData['companyid']);
                $gmail = new GmailAuthenticator($company);
                $gmail = $gmail->getThreadsHelper();

                $subjectLine = $data["emailSubject"] ?? $this->getSubjectLine($data['name'], $direction);

                if ($threadIds && $threadIds['bwd_threadid']) {
                    $send = $gmail->replyToEmail(
                        [
                            'name' => $clientData['name'],
                            'email' => $clientData['email']
                        ],
                        $data['emailBody'],
                        $threadIds['bwd_threadid'],
                        $threadIds['bwd_msgid'],
                        $data['attachments']
                    );
                } else {
                    $send = $gmail->sendEmail(
                        [
                            'name' => $clientData['name'],
                            'email' => $clientData['email']
                        ],
                        $subjectLine,
                        $data['emailBody'],
                        $data['attachments']
                    );
                }

                if ($send == null) {
                    return $this->handleEmailSendStatus($data['id'] ?? $data['designid'], $send, $direction, $data);
                }

                if (reset($send->labelIds) === 'SENT') {
                    // mark as read forward design email only
                    $company = new Company(0);
                    $gmail = new GmailAuthenticator($company);
                    $gmail = $gmail->getThreadsHelper();
                    $gmail->markThreadAsRead($threadIds['fwd_threadid']);
                }
            }
        } catch (Throwable $th) {
            $directionColumn = $direction->getValue() === OrderSendDirection::FORWARD()->getValue() ? "fwd_sent" : "bwd_sent";
            $dataForUpdating = [$directionColumn => OrderSendStatus::NOTSENT()->getValue()];
            if ($direction->getValue() === OrderSendDirection::BACKWARD()->getValue()) {
                $dataForUpdating['status'] = OrderStatus::PENDING();
            }
            $this->database->update('design', $dataForUpdating, ['id' => $data['designId'] ?? $data['id']]);
        }

        return $this->handleEmailSendStatus($data['id'] ?? $data['designid'], $send, $direction, $data);
    }

    public function prepareEmailBody(array $data): string
    {
        $loader = new Twig\Loader\FilesystemLoader(__DIR__ . '/../../templates');
        $twig = new Twig\Environment($loader, ['debug' => true]);
        $twig->addExtension(new DebugExtension());

        $clientData = $this->database->select('client', ['name', 'companyid'], ['id' => $data['clientid']]);
        $clientData = reset($clientData);

        $companiesReader = new CompaniesReader();
        $companiesbyId = $companiesReader->read();
        $company = $companiesbyId[$clientData['companyid']];

        $htmlContent = $twig->render(
            "client/order.html",
            [
                'clientname' => explode(" ", $clientData['name'])[0],
                'name' => $data['name'],
                'notes' => $data['notes'] ? $data['notes'] : null,
                'company' => $company
            ]
        );

        return $htmlContent;
    }

    public function getSubjectLine(string $orderName, OrderSendDirection $direction, string $addendum = ''): string
    {
        return ($direction->getValue() === OrderSendDirection::BACKWARD()->getValue() ? "Order Completed: $orderName" : "$orderName") . ($addendum !== '' ? " | " : "") . $addendum;
    }

    public function handleEmailSendStatus(int $id, Google_Service_Gmail_Message $send = null, OrderSendDirection $direction, array $data = null): bool
    {
        if ($send == null) {
            if ($this->attempts > 3) {
                error_log("Order Id: $id failed even after 3 tries");
                return false;
            }

            $this->attempts++;
            $this->send($direction->getValue(), $data);
        }
        if (reset($send->labelIds) === 'SENT') {
            if ($direction->getValue() === OrderSendDirection::FORWARD()->getValue()) {
                $updatingBoolColumn = 'fwd_sent';
                $updatingDataColumn = 'fwd_threadid';
                $updatingTimeColumn = 'fwd_time';
            } else {
                $updatingBoolColumn = 'bwd_sent';
                $updatingDataColumn = 'bwd_threadid';
                $updatingTimeColumn = 'bwd_time';
            }
            $this->database->update(
                'design',
                [
                    $updatingBoolColumn => OrderSendStatus::SENT()->getValue(),
                    'ssc' => OrderStatus::PENDING()->getValue(),
                    $updatingDataColumn => $send->getThreadId(),
                    $updatingTimeColumn => date('Y-m-d H:i:s')
                ],
                ['id' => $id]
            );
            http_response_code(200);
            return true;
        }
        http_response_code(500);
        return false;
    }

    public function saveForClassification(string $threadId, string $msgId, int $deptId, array $emailData)
    {
        $this->database->insert('email_class', [
            'thread_id' => $threadId,
            'msg_id' => $msgId,
            'dept_id' => $deptId,
            'subject' => $emailData['subject'],
            'msg_body' => $emailData['body'],
            'attachments' => implode(", ", array_column($emailData['attachments'], 'name'))
        ]);
    }
}
