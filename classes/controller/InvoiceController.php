<?php

namespace Controller;

use DateTime;
use enums\Company;
use Generators\InvoicePdfGenerator;
use GmailAuthenticator;
use Readers\ClientsReader;
use Readers\InvoicesReader;
use Writers\InvoicesWriter;

class InvoiceController extends Controller
{
    public function readAction($id = '')
    {
        $invoicesReader = new InvoicesReader();

        $companyToEnums = [
            'bww' => Company::BWW(),
            'itec' => Company::ITEC(),
            'thread' => Company::THREAD(),
        ];

        if (!array_key_exists($id, $companyToEnums)) {
            echo json_encode($invoicesReader->Read(null, $id !== 'all'));

            return;
        }

        $companyEnum = $companyToEnums[$id];
        echo json_encode($invoicesReader->Read($companyEnum));
    }

    public function updateStatusAction($id = '')
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->database->query(
            'UPDATE `invoice` SET `status` =' . '
            CASE
                WHEN `status` = 0 THEN 1
                WHEN `status` = 1 THEN -1
                WHEN `status` = -1 THEN 0
            END' .
            ' WHERE `id` = :id',
            [
                ':id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }

    public function generateCollectionsAction()
    {
        $writer = new InvoicesWriter();
        $writer->Write();
    }

    public function generateInvoicePDFAction($id = '', $idparent = null)
    {
        $generator = new InvoicePdfGenerator($this->twig);

        $generator->generate($id, $idparent);
    }

    public function generateAllInvoicesPDFAction()
    {
        $invoicesReader = new InvoicesReader();
        $billableClients = $invoicesReader->getCurrentMonthBillableClients();

        $clientsReader = new ClientsReader();
        $clientEmails = $clientsReader->getAllEmails();

        $generator = new InvoicePdfGenerator($this->twig);

        $previousMonth = new DateTime('-1 month');

        foreach ($billableClients as $client) {
            [$content, $clientData, $invoiceId] = $generator->generate($client);

            $infoVariables = [
                'EnterNameHere' => current(explode(' ', $clientData['clientinfo']['clientname'])),
                'EnterInvoicePeriodHere' => $previousMonth->format('F, Y'),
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

            $gmail->sendEmail(
                [
                    'name' => $clientData['clientinfo']['clientname'],
                    'email' => $clientEmails[$client]
                ],
                'Invoice #' . $invoiceId . ' for the month of ' . $previousMonth->format('F Y'),
                $emailContent,
                $content
            );
            die();
        }
    }
}
