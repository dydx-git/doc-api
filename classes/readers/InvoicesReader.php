<?php

namespace Readers;

use DateTime;
use enums\Company;
use enums\InvoiceStatus;
use Medoo\Medoo;
use models\Invoice;

class InvoicesReader extends Reader
{
    public function Read(Company $company = null): array
    {
        $lastMonth = new DateTime('-1 month');

        $invoices = $this->database->select(
            'invoice',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
                '[>]paym' => ['client.paym' => 'id'],
            ],
            [
                'client.name(clientname)',
                'company.name(companyname)',
                'client.email(email)',
                'invoice.id(id)',
                'paym.name(paym)',
                'invoice.amount(amount)',
                'invoice.awss(awss)',
                'invoice.status(status)',
                'invoice.date(date)',
                'client.email(email)',
            ],
            is_null($company) ?
                [
                    'status' => InvoiceStatus::PENDING()->getValue(),
                    'date[!]' => $lastMonth->format('Y-m-02'),
                    'ORDER' => ['id' => 'DESC']
                ] :
                Medoo::raw(
                    'WHERE EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth AND client.companyid = :company',
                    [
                        ':previousMonth' => $this->pastMonth->format('Ym'),
                        ':company' => $company,
                    ]
                )
        );

        return $this->bindStatusInfo($invoices);
    }

    public function getCurrentMonthBillableClients()
    {
        $pastMonth = new DateTime('-1 month');

        $data = $this->database->select(
            'design',
            [
                'clientid' => Medoo::raw('DISTINCT (clientid)'),
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth',
                [
                    ':previousMonth' => $pastMonth->format('Ym'),
                ]
            )
        );

        return array_column($data, 'clientid');
    }

    public function invoiceExists(int $clientid = null)
    {
        return $this->database->select(
            'invoice',
            [
                'id',
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth' .
                    Invoice::getRawQueryAddition($clientid),
                Invoice::getRawParameters($clientid)
            )
        );
    }

    private function bindStatusInfo(array $invoices)
    {
        $statusInfo = [
            0 => 'Due',
            1 => 'Paid',
            -1 => 'Late',
        ];

        $invoicesData = [];

        foreach ($invoices as $invoice) {
            $invoice['statusInfo'] = $statusInfo[$invoice['status']];
            $invoicesData[] = $invoice;
        }

        return $invoicesData;
    }
}
