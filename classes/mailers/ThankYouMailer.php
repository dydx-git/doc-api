<?php

namespace Mailer;

use enums\Company;
use GmailAuthenticator;
use Readers\ClientsReader;

class ThankYouMailer extends Mailer
{
    public function prepareEmailBody(array $data): string
    {
        $infoVariables = [
            'EnterNameHere' => current(explode(' ', $data['clientname'])),
            'EnterInvoiceNumberHere' => $data['invoiceid'],
            'EnterCompanyNameHere' => $data['companyname'],
            'EnterCompanyAddressHere' => $data['companyaddress']
        ];

        $emailContent = file_get_contents(__DIR__ . '/../../templates/client/invoice-email/thank-you.html');

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    private function updateThankYouEmailed($invoiceId)
    {
        $this->database->update(
            'invoice',
            [
                'thanked' => 1
            ],
            [
                'id' => $invoiceId
            ]
        );
    }

    public function send(int $invoiceId): bool
    {
        $data = $this->database->select(
            'client',
            [
                '[>]company' => ['companyid' => 'id'],
                '[>]invoice' => ['id' => 'clientid']
            ],
            [
                'invoice.id(invoiceid)',
                'invoice.status(status)',
                'invoice.thanked(thankstatus)',
                'invoice.thread_id(threadId)',
                'client.name(clientname)',
                'client.email(clientemail)',
                'company.name(companyname)',
                'company.id(companyid)',
                'company.address(companyaddress)'
            ],
            [
                'invoice.id' => $invoiceId
            ]
        );
        $data = count($data) == 1 ? reset($data) : $data;
        if (!(bool) $data['status'] || (bool) $data['thankstatus']) {
            http_response_code(500);
            echo json_encode("invoice hasn't been paid yet or thank you email already sent");
            return false;
        }

        $emailContent = $this->prepareEmailBody($data);

        $clientEmail = ClientsReader::parseMultipleEmails($data['clientemail']);

        $company = new Company((int)$data['companyid']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();

        $threadId = $data['threadId'];
        if ($threadId) {
            $threadMessages = ($gmail->getThread($threadId))->getMessages();
            $msgId = reset($threadMessages)->getId();
            $send = $gmail->replyToEmail(
                [
                    'name' => $data['clientname'],
                    'email' => $clientEmail
                ],
                $emailContent,
                $threadId,
                $msgId
            );
        } else {
            $send = $gmail->sendEmail(
                [
                    'name' => $data['clientname'],
                    'email' => $clientEmail
                ],
                'Thank You For The Payment',
                $emailContent
            );
        }

        if (reset($send->labelIds) === 'SENT') {
            $this->updateThankYouEmailed($invoiceId);
            http_response_code(200);
            return true;
        } else {
            http_response_code(500);
            return false;
        }
    }
}
