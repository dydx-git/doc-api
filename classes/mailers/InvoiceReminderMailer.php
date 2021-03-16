<?php

use enums\Company;
use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use Mailer\Mailer;
use models\Invoice;
use Readers\ClientsReader;

class InvoiceReminderMailer extends Mailer
{
    public function prepareEmailBody(array $data, DateTime $yearMonth = null): string
    {
        $infoVariables = Invoice::getEmailTemplateInfoVariables($data, $yearMonth);

        $emailContent = file_get_contents(__DIR__ . '/../../templates/client/invoice-email/reminder.html');

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    private function updateInvoiceEmaied($invoiceId)
    {
        $now = new DateTime();
        $result = $this->database->update('invoice', [
            'emailed' => 1,
            'last_emailed' => $now->format('Y-m-d H:i:s')
        ], [
            'id' => $invoiceId
        ])->rowCount() !== 0 ? true : false;

        return $result;
    }

    public function send(int $clientId, DateTime $yearMonth = null): bool
    {
        $outputMode = new InvoicePDFOutputMode('S');

        $generator = new InvoicePdfGenerator();
        [$content, $clientData, $invoiceId] = $generator->generate($clientId, $outputMode, $yearMonth);

        if (!$content) {
            return false;
        }

        $clientsReader = new ClientsReader();

        $parsedClientEmail = $clientsReader->parseMultipleEmails($clientData['clientinfo']['clientemail']);

        $emailContent = $this->prepareEmailBody($clientData, $yearMonth);

        $company = new Company((int)$clientData['companyinfo']['id']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();

        $now = new DateTime();
        $timePeriod = $yearMonth ?? $this->previousMonth;
        $diff = $now->diff($timePeriod);
        $monthsSince = round($diff->y * 12 + $diff->m + $diff->d / 30);
        $subjectLine = $monthsSince > 2
            ? "YOU HAVE AN INVOICE PENDING FOR $monthsSince MONTHS. PLEASE PAY ASAP."
            : "Reminder: Invoice #$invoiceId for the month of " . $timePeriod->format('F Y');

        $send = $gmail->sendEmail(
            [
                'name' => $clientData['clientinfo']['clientname'],
                'email' => $parsedClientEmail
            ],
            $subjectLine,
            $emailContent,
            ['name' => "Invoice #$invoiceId.pdf", 'content' => $content]
        );

        if (reset($send->labelIds) === 'SENT') {
            $this->updateInvoiceEmaied($invoiceId);
            http_response_code(200);
            echo 'email sent to ' . $clientId;
            return true;
        } else {
            http_response_code(500);
            return false;
        }
    }
}
