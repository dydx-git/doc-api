<?php

use enums\Company;
use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use Mailer\Mailer;
use models\Invoice;
use Readers\ClientsReader;
use Readers\InvoicesReader;

class InvoiceMailer extends Mailer
{
    public function is_month_correct(array $invoices)
    {
        foreach ($this->invoices as $invoice) {
            $invoice_date = new DateTime($invoice['date']);
            if ($invoice_date->format('m') == $this->previousMonth->format('m')) {
                return true;
            }

            return false;
        }
    }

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

    public function prepareEmailBody(array $data, DateTime $yearMonth = null): string
    {
        $infoVariables = Invoice::getEmailTemplateInfoVariables($data, $yearMonth);

        $emailContent = file_get_contents(__DIR__ . '/../../templates/client/invoice-email/' . $data['clientinfo']['paym'] . '/email.html');

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    public function send(int $client, string $outputMode = 'S', DateTime $yearMonth = null): bool
    {
        $outputMode = new InvoicePDFOutputMode($outputMode);

        $generator = new InvoicePdfGenerator();
        [$content, $clientData, $invoiceId] = $generator->generate($client, $outputMode, $yearMonth);

        if (!$content) {
            return false;
        }

        $clientsReader = new ClientsReader();

        $parsedClientEmail = $clientsReader->parseMultipleEmails($clientData['clientinfo']['clientemail']);

        $emailContent = $this->prepareEmailBody($clientData, $yearMonth);

        $company = new Company((int)$clientData['companyinfo']['id']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();

        $isEmailSentAlready = $this->isEmailSentAlready($client);

        $timePeriod = $yearMonth ?? $this->previousMonth;
        $send = $gmail->sendEmail(
            [
                'name' => $clientData['clientinfo']['clientname'],
                'email' => $parsedClientEmail
            ],
            ($isEmailSentAlready ? 'Revised ' : '') . "Invoice #$invoiceId for the month of " . $timePeriod->format('F Y'),
            $emailContent,
            ['name' => "Invoice #$invoiceId.pdf", 'content' => $content]
        );

        if (reset($send->labelIds) === 'SENT') {
            $this->updateInvoiceEmaied($invoiceId);
            http_response_code(200);
            echo 'email sent to ' . $client;
            return true;
        } else {
            http_response_code(500);
            return false;
        }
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
