<?php

use enums\Company;
use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use Mailer\Mailer;
use models\Invoice;
use Readers\ClientsReader;

class InvoiceReminder extends InvoiceMailer
{

    private function getSubjectLine(int $invoiceId): string
    {
        $now = new DateTime();
        $diff = $now->diff($this->timePeriod);
        $monthsSince = round($diff->y * 12 + $diff->m + $diff->d / 30);
        $subjectLine = $monthsSince > 2
            ? "YOU HAVE AN INVOICE PENDING FOR $monthsSince MONTHS. PLEASE PAY ASAP."
            : "Reminder: Invoice #$invoiceId for the month of " . $this->timePeriod->format('F Y');
        return $subjectLine;
    }

    public function send(int $clientId): bool
    {
        [$pdf, $clientData, $companyData, $invoiceId] = $this->getClientInvoiceData($clientId, 'S');

        if (!$pdf) {
            echo json_encode('no invoice found');
            return false;
        }

        $templatePath = __DIR__ . '/../../templates/client/invoice-email/reminder.html';
        $emailContent = $this->prepareEmailBody(array_merge($clientData, $companyData), $templatePath);
        $company = new Company((int)$companyData['companyid']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();
        $send = $gmail->sendEmail(
            [
                'name' => $clientData['clientname'],
                'email' => $clientData['clientemail']
            ],
            $this->getSubjectLine($invoiceId),
            $emailContent,
            ['name' => "Invoice #$invoiceId.pdf", 'content' => $pdf]
        );

        return $this->handleEmailSendStatus($send, $invoiceId, $clientId);
    }
}
