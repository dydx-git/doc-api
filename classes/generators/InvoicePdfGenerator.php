<?php

namespace Generators;

use DatabaseConnector;
use DateTime;
use Dompdf\Dompdf;
use Medoo\Medoo;
use Readers\InvoicesReader;
use Twig;

class InvoicePdfGenerator
{
    protected $twig;

    public function __construct(Twig\Environment $twig)
    {
        $this->twig = $twig;
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function generate(int $clientid = null, string $yearMonth = null)
    {
        $generator = new InvoiceGenerator();
        $reader = new InvoicesReader();

        $paymCharges = $this->database->select(
            'paym',
            [
                'id',
                'tc',
            ],
        );
        $paymCharges = array_column($paymCharges, 'tc', 'id');

        if ($clientid) {
            $data = $generator->getFullSpecificMonthInfoOfAClient($clientid, $yearMonth);

            $htmlContent = $this->twig->render('client/invoice/itec.html.php', [
                'client' => $data['clientinfo'],
                'designs' => $data['designinfo'],
                'amount' => array_sum(array_column($data['designinfo'], 'price')),
                'charges' => $paymCharges[$data['clientinfo']['paym']],
                'result' => $reader->invoiceExists($clientid),
                'now' => new DateTime('-1 month'),
                'should_email' => false,
            ]);

            return;
        }

        $reader = new InvoicesReader();
        $clients = $reader->getCurrentMonthBillableClients();

        foreach ($clients as $client) {
            $data = $generator->getFullSpecificMonthInfoOfAClient($client, $yearMonth);
            $invoiceId = $reader->invoiceExists($client)[0];
            $htmlContent = $this->twig->render('client/invoice/itec.html.php', [
                'client' => $data['clientinfo'],
                'designs' => $data['designinfo'],
                'amount' => array_sum(array_column($data['designinfo'], 'price')),
                'charges' => $paymCharges[$data['clientinfo']['paym']],
                'result' => reset($invoiceId),
                'now' => new DateTime('-1 month'),
                'should_email' => false,
            ]);
        }

        $dompdf = new Dompdf();
        $dompdf->loadHtml($htmlContent);

        // Render the HTML as PDF
        $dompdf->render();

        // Output the generated PDF to Browser
        $dompdf->stream();
    }
}
