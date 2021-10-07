<?php

use enums\Company;
use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use models\Invoice;
use Readers\ClientsReader;
use Readers\InvoicesReader;

class InvoiceSender extends InvoiceMailer
{
    private function isEmailSentAlready($client)
    {
        $result = $this->database->select('invoice', [
            'clientid', 'emailed'
        ], [
            'date[>=]' => $this->previousMonth->format('Y-m-01'),
            'clientid' => $client
        ]);
        return (bool) reset($result)['emailed'];
    }

    private function getSubjectLine(int $invoiceId, int $clientId)
    {
        return ($this->isEmailSentAlready($clientId) ? 'Revised ' : '')
            . "Invoice #$invoiceId for the month of " . $this->timePeriod->format('F Y');
    }

    public function send(int $clientId, string $outputMode = 'S'): bool
    {
        [$pdf, $clientData, $companyData, $invoiceId] = $this->getClientInvoiceData($clientId, $outputMode);

        $isDataFetchSuccessful = $pdf && $clientData && $companyData && $invoiceId;

        if (!$isDataFetchSuccessful) {
            return false;
        }

        $templatePath = __DIR__ . '/../../templates/client/invoice-email/' . $clientData['paym'] . '/email.html';
        $emailContent = $this->prepareEmailBody(array_merge($clientData, $companyData), $templatePath);

        $company = new Company((int)$companyData['companyid']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();

        $send = $gmail->sendEmail(
            [
                'name' => $clientData['clientname'],
                'email' => $clientData['clientemail']
            ],
            $this->getSubjectLine($invoiceId, $clientId),
            $emailContent,
            ['name' => "Invoice #$invoiceId.pdf", 'content' => $pdf, 'type' => 'application/pdf']
        );

        return $this->handleEmailSendStatus($send, $invoiceId, $clientId);
    }

    public function sendAll()
    {
        $invoiceReader = new InvoicesReader();

        if (!$invoiceReader->invoiceExists()) {
            echo json_encode('please generate revenue or invoices first');
            http_response_code(500);
            return false;
        }

        $billableClients = $invoiceReader->getCurrentMonthBillableClients();

        foreach ($billableClients as $client) {
            if ($this->isEmailSentAlready($client)) {
                continue;
            }

            $this->send($client);
        }
    }
}
