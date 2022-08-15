<?php

use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use Mailer\Mailer;
use models\Invoice;
use Readers\ClientsReader;

abstract class InvoiceMailer extends Mailer
{
    public function prepareEmailBody(array $data, string $templatePath = ''): string
    {
        if (empty($templatePath)) {
            echo json_encode('please specify an email template path');
            return false;
        }
        $infoVariables = Invoice::getEmailTemplateInfoVariables($data, $this->timePeriod);

        $emailContent = file_get_contents($templatePath);

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    protected function updateInvoiceEmailed($invoiceId, $threadId)
    {
        $now = new DateTime();
        $result = $this->database->update('invoice', [
            'emailed' => 1,
            'last_emailed' => $now->format('Y-m-d H:i:s'),
            'thread_id' => $threadId
        ], [
            'id' => $invoiceId
        ])->rowCount() !== 0 ? true : false;

        return $result;
    }

    protected function getClientInvoiceData(int $client, string $outputMode = 'S')
    {
        $outputMode = new InvoicePDFOutputMode($outputMode);

        $generator = new InvoicePdfGenerator();
        [$content, $data, $invoiceId] = $generator->generate($client, $outputMode, $this->timePeriod);

        if (!$content) {
            return false;
        }

        $data['clientinfo']['clientemail'] = ClientsReader::parseMultipleEmails($data['clientinfo']['clientemail']);

        return [
            $content,
            $data['clientinfo'],
            $data['companyinfo'],
            $invoiceId
        ];
    }

    protected function handleEmailSendStatus(Google_Service_Gmail_Message $send, int $invoiceId, int $clientId): bool
    {
        if (!is_null($send->labelIds) && reset($send->labelIds) === 'SENT') {
            $this->updateInvoiceEmailed($invoiceId, $send->getThreadId());
            http_response_code(200);
            echo 'email sent to ' . $clientId;
            return true;
        } else {
            http_response_code(500);
            error_log("Failed for client: $clientId");
            return false;
        }
    }

    abstract public function send(int $id): bool;
}
