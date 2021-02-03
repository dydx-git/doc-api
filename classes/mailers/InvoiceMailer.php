<?php

use enums\Company;
use enums\InvoicePDFOutputMode;
use Generators\InvoicePdfGenerator;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\InvoicesReader;

class InvoiceMailer
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);

        $this->emailedClientsInvoice = false;
        $this->previousMonth = new DateTime('-1 month');
    }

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

    public function isEmailSentAlready($client)
    {
        if ($this->emailedClientsInvoice !== false) {
            return boolval($this->emailedClientsInvoice[$client]);
        }

        $this->emailedClientsInvoice = $this->database->select('invoice', [
            'clientid', 'emailed'
        ], [
            'date[>=]' => $this->previousMonth->format('Y-m-01'),
            'emailed' => 1
        ]);
        if ($this->emailedClientsInvoice) {
            $this->emailedClientsInvoice = array_column($this->emailedClientsInvoice, 'emailed', 'clientid');   
        }
        return $this->isEmailSentAlready($client);
    }

    public function updateInvoiceEmaied($invoiceId)
    {
        $result = $this->database->update('invoice', [
            'emailed' => 1
        ], [
            'id' => $invoiceId
        ])->rowCount() !== 0 ? true : false;

        return $result;
    }

    private function prepareEmailBody(array $data)
    {
        $infoVariables = [
            'EnterNameHere' => current(explode(' ', $data['clientinfo']['clientname'])),
            'EnterInvoicePeriodHere' => $this->previousMonth->format('F, Y'),
            'EnterLinkHere' => $data['companyinfo']['website'] . 'pay-now.html',
            'EnterCompanyNameHere' => $data['companyinfo']['companyname'],
            'EnterCompanyAddressHere' => $data['companyinfo']['companyaddress'],
            'EnterCompanyWebsiteHere' => $data['companyinfo']['website'],
            'EnterCompanyEmailHere' => $data['companyinfo']['companyemail'],
        ];

        $emailContent = file_get_contents(__DIR__ . '/../../templates/client/invoice-email/' . $data['clientinfo']['paym'] . '/email.html');

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
        }

        return $emailContent;
    }

    public function send(int $client, string $outputMode = 'S')
    {
        $outputMode = new InvoicePDFOutputMode($outputMode);

        $generator = new InvoicePdfGenerator();
        [$content, $clientData, $invoiceId] = $generator->generate($client, $outputMode);

        if (!$content) {
            return false;
        }

        $clientsReader = new ClientsReader();

        $parsedEmail = $clientsReader->parseMultipleEmails($clientData['clientinfo']['clientemail']);
        $parsedClientEmail = count($parsedEmail) == 1 ? reset($parsedEmail) : $parsedEmail;

        $emailContent = $this->prepareEmailBody($clientData);

        $company = new Company((int)$clientData['companyinfo']['id']);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getMessagesHelper();

        $isEmailSentAlready = $this->isEmailSentAlready($client);

        $send = $gmail->sendEmail(
            [
                'name' => $clientData['clientinfo']['clientname'],
                'email' => $parsedClientEmail
            ],
            ($isEmailSentAlready ? 'Revised ' : '') . "Invoice #$invoiceId for the month of " . $this->previousMonth->format('F Y'),
            $emailContent,
            ['name' => "Invoice #$invoiceId.pdf", 'content' => $content]
        );

        if (reset($send->labelIds) === 'SENT') {
            $this->updateInvoiceEmaied($invoiceId);
            echo 'email sent to ' . $client;
        }
    }

    public function sendAll()
    {
        $invoiceReader = new InvoicesReader();

        if (!$invoiceReader->invoiceExists()) {
            echo json_encode('please generate revenue or invoices first');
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
