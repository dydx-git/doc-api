<?php

namespace Generators;

use DatabaseConnector;
use DateTime;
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
            $invoiceId = $reader->invoiceExists($clientid)[0];
            $htmlContent = $this->twig->render('client/invoice/thread.html', [
                'client' => $data['clientinfo'],
                'designs' => $data['designinfo'],
                'amount' => array_sum(array_column($data['designinfo'], 'price')),
                'charges' => $paymCharges[$data['clientinfo']['paym']],
                'result' => reset($invoiceId),
                'now' => new DateTime('-1 month'),
                'should_email' => false,
            ]);

            $mpdf = new \Mpdf\Mpdf();
            $mpdf->WriteHTML($htmlContent);
            $mpdf->Output();
        }
    }
}
