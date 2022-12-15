<?php

namespace Readers;

use DateTime;
use enums\Company;
use enums\InvoiceStatus;
use Medoo\Medoo;
use models\Invoice;

class InvoicesReader extends Reader
{
    public function read(Company $company = null, bool $pendingOnly = null): array
    {
        $lastMonth = new DateTime('-1 month');

        $columnsToSelect = [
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
            'clientid',
            'invoice.thanked(thanked)',
            // selecting any previous date would work because
            // we'd want to allow sending reminder emails to
            // anyone after a week
            'last_emailed_weeks_ago' => Medoo::raw("IFNULL(invoice.last_emailed, '2021-01-31')")
        ];
        $tablesToJoin = [
            '[>]client' => ['clientid' => 'id'],
            '[>]company' => ['client.companyid' => 'id'],
            '[>]paym' => ['client.paym' => 'id'],
        ];
        if (!$company && !$pendingOnly) {
            $columnsToSelect[] = 'employee.name';
            $tablesToJoin['[>]employee'] = ['client.employeeid' => 'id'];
        }

        $rawWhereParameters = [
            ':previousMonth' => $lastMonth->format('Ym')
        ];
        $rawWhereQuery = 'WHERE EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth';

        if ($pendingOnly) {
            $rawWhereParameters[':paid'] = InvoiceStatus::PAID()->getValue();
            $rawWhereQuery .= ' AND invoice.status IS NOT :paid';
        }

        if ($company) {
            $rawWhereParameters[':company'] = $company->getValue();
            $rawWhereQuery .= ' AND client.companyid = :company';
        }

        $invoices = $this->database->select(
            'invoice',
            $tablesToJoin,
            $columnsToSelect,
            is_null($company) ?
                [
                    'status' => $pendingOnly ?
                        InvoiceStatus::PENDING()->getValue() :
                        [
                            InvoiceStatus::PENDING()->getValue(),
                            InvoiceStatus::PAID()->getValue(),
                            InvoiceStatus::LATE()->getValue()
                        ],
                    'ORDER' => ['id' => 'DESC']
                ] :
                Medoo::raw(
                    $rawWhereQuery,
                    $rawWhereParameters
                )
        );

        $now = new DateTime();
        foreach ($invoices as $key => $value) {
            $lastEmailed = $value['last_emailed_weeks_ago'];
            if ($lastEmailed == 0) {
                $weeksAgo = 0;
            } else {
                $lastEmailed = new DateTime($lastEmailed);
                $weeksAgo = intval($lastEmailed->diff($now)->days / 7);
            }
            $invoices[$key]['last_emailed_weeks_ago'] = $weeksAgo;
        }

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

    public function invoiceExists(int $clientid = null, DateTime $yearMonth = null)
    {
        $result = $this->database->select(
            'invoice',
            [
                'id',
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth' .
                    Invoice::getRawQueryAddition($clientid),
                Invoice::getRawParameters($clientid, $yearMonth)
            )
        );

        if (count($result) > 0) {
            $result = $result[0];
            return reset($result);
        }

        return false;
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

    public function readInvoiceAmount(int $invoiceId)
    {
        $result = $this->database->select('invoice', ['amount'], ['id' => $invoiceId]);
        return $result;
    }
}
