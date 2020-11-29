<?php

use enums\Company;
use Generators\InvoicePdfGenerator;
use Medoo\Medoo;
use Readers\ClientsReader;
use Readers\InvoicesReader;

class InvoiceMailer
{
    protected Medoo $database;
    protected $twig;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);

        $loader = new Twig\Loader\FilesystemLoader(__DIR__ . '/../../templates');
        $this->twig = new Twig\Environment($loader, ['debug' => true]);
        $this->twig->addExtension(new \Twig\Extension\DebugExtension());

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
            'date[>=]' => $this->previousMonth->format('Y-m-01')
        ]);
        $this->emailedClientsInvoice = array_column($this->emailedClientsInvoice, 'emailed', 'clientid');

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

    public function send()
    {
        $invoicesReader = new InvoicesReader();
        $billableClients = $invoicesReader->getCurrentMonthBillableClients();

        $clientsReader = new ClientsReader();
        $clientEmails = $clientsReader->getAllEmails();

        $generator = new InvoicePdfGenerator($this->twig);

        foreach ($billableClients as $client) {
            if ($this->isEmailSentAlready($client)) {
                continue;
            }

            [$content, $clientData, $invoiceId] = $generator->generate($client);

            $infoVariables = [
                'EnterNameHere' => current(explode(' ', $clientData['clientinfo']['clientname'])),
                'EnterInvoicePeriodHere' => $this->previousMonth->format('F, Y'),
                'EnterLinkHere' => $clientData['companyinfo']['website'] . 'pay-now.html',
                'EnterCompanyNameHere' => $clientData['companyinfo']['companyname'],
                'EnterCompanyAddressHere' => $clientData['companyinfo']['companyaddress'],
                'EnterCompanyWebsiteHere' => $clientData['companyinfo']['website'],
                'EnterCompanyEmailHere' => $clientData['companyinfo']['companyemail'],
            ];

            $emailContent = file_get_contents(__DIR__ . '/../../templates/client/invoice-email/' . $clientData['clientinfo']['paym'] . '/email.html');

            foreach ($infoVariables as $infoReplace => $companyInfo) {
                $emailContent = str_replace($infoReplace, $companyInfo, $emailContent);
            }

            // $company = new Company((int)$clientData['companyinfo']['id']);
            $company = new Company(1);
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getGmailClient();

            $send = $gmail->sendEmail(
                [
                    'name' => $clientData['clientinfo']['clientname'],
                    'email' => $clientEmails[$client]
                ],
                "Invoice #$invoiceId for the month of " . $this->previousMonth->format('F Y'),
                $emailContent,
                ['name' => "Invoice #$invoiceId.pdf", 'content' => $content]
            );

            if (reset($send->labelIds) === 'SENT') {
                $this->updateInvoiceEmaied($invoiceId);
                echo 'email sent to ' . $client;
            }
        }
    }
}
