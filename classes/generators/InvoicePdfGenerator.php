<?php

namespace Generators;

use DatabaseConnector;
use DateTime;
use enums\InvoicePDFOutputMode;
use Medoo\Medoo;
use Mpdf\Mpdf;
use Readers\InvoicesReader;
use Twig;
use Twig\Extension\DebugExtension;
use Twig\TwigFilter;

class InvoicePdfGenerator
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
        $this->twig->addExtension(new DebugExtension());

        $patchQuantityExtractorFilter = new TwigFilter("patchQuantityExtractorFilter", function (string $text) {
            $matches = [];
            if (preg_match('/([\d,]+)\s+(pieces|pcs)/i', $text, $matches)) {
                return $matches[1];
            }
            return 0;
        });
        $this->twig->addFilter($patchQuantityExtractorFilter);
    }

    public function generate(int $clientid, InvoicePDFOutputMode $outputMode, DateTime $yearMonth = null)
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

        $companies = [1 => 'itec', 2 => 'bww', 3 => 'thread'];

        $data = $generator->getFullSpecificMonthInfoOfAClient($clientid, $yearMonth);

        if (!$data) {
            echo json_encode("no data found");
            return false;
        }

        $invoiceId = $reader->invoiceExists($clientid, $yearMonth);

        $company = (int)$data['companyinfo']['companyid'];
        $company = $companies[$company];
        $amount = array_sum(array_column($data['designinfo'], 'price'));
        $amountPaidAlready = array_sum(array_column($data['designInfoOfPctPaid'], 'amount_paid'));
        $htmlContent = $this->twig->render("client/invoice/$company.html", [
            'client' => $data['clientinfo'],
            'company' => $data['companyinfo'],
            'designs' => $data['designinfo'],
            'pct_paid_designs' => $data['designInfoOfPctPaid'],
            'amount_paid_already' => $amountPaidAlready,
            'amount' => $amount,
            'charges' => $data['clientinfo']['istcrequired'] == 1 ? $paymCharges[$data['clientinfo']['paym']] * $amount / 100 : 0,
            'result' => $invoiceId,
            'now' => $yearMonth ?? new DateTime('-1 month'),
            'should_email' => false,
        ]);
        unset($data['designinfo']);

        $mpdf = new Mpdf();
        // $mpdf->showImageErrors = true;
        $mpdf->WriteHTML($htmlContent);

        header('Access-Control-Expose-Headers:Content-Disposition');
        ob_end_clean();
        return [
            $mpdf->Output("Invoice #$invoiceId.pdf", $outputMode),
            $data,
            $invoiceId
        ];
    }
}
