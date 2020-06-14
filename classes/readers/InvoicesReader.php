<?php

namespace Readers;

use enums\Company;
use enums\InvoiceStatus;
use Medoo\Medoo;

class InvoicesReader extends Reader
{
    public function Read(Company $company = null): array
    {
        $invoices = $this->database->select(
            'invoice',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
                '[>]paym' => ['client.paym' => 'id']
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
                'client.email(email)'
            ],
            is_null($company) ?
                ['status' => InvoiceStatus::PENDING()->getValue()] :
                Medoo::raw(
                    'WHERE EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth AND client.companyid = :company',
                    [
                        ':previousMonth' => $this->pastMonth->format('Ym'),
                        ':company' => $company
                    ]
                )
        );

        return $this->bindStatusInfo($invoices);
    }

    public function bindStatusInfo(array $invoices)
    {
        $statusInfo = [
            0 => 'Due',
            1 => 'Paid',
            -1 => 'Late'
        ];

        $invoicesData = [];

        foreach ($invoices as $invoice) {
            $invoice['statusInfo'] = $statusInfo[$invoice['status']];
            $invoicesData[] = $invoice;
        }

        return $invoicesData;
    }
}
