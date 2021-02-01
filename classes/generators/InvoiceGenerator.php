<?php

namespace Generators;

use DatabaseConnector;
use DateTime;
use Medoo\Medoo;
use Writers\InvoicesWriter;

class InvoiceGenerator
{
    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function getFullSpecificMonthInfoOfAClient(int $clientid, string $yearMonth = null)
    {
        if (!$yearMonth) {
            $previousMonth = new DateTime('-1 month');
            $yearMonth = $previousMonth;
        } else {
            $yearMonth = DateTime::createFromFormat('Y-m', $yearMonth);
        }

        $designs = $this->database->select(
            'design',
            [
                'design.name(designname)',
                'price',
                'date',
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth
                    AND design.clientid = :clientid',
                [
                    ':previousMonth' => $yearMonth->format('Ym'),
                    ':clientid' => $clientid,
                ]
            )
        );

        if (!$designs) {
            return false;
        }

        $invoicingInfo = $this->getClientAndCompanyInfo($clientid);
        $invoicingInfo['designinfo'] = $designs;

        // writing/updating to database the new/revised invoice data
        $invoicesWriter = new InvoicesWriter();

        if ($invoicesWriter->WriteOrUpdateSingleInvoice($clientid)) {
            return $invoicingInfo;
        } else {
            return false;
        }
    }

    private function getClientAndCompanyInfo(int $clientid)
    {
        $clientInfo = $this->database->select(
            'client',
            [
                '[>]company' => ['companyid' => 'id'],
            ],
            [
                'clientinfo' => [
                    'client.id',
                    'client.name(clientname)',
                    'client.address(clientaddress)',
                    'paym',
                    'phone',
                    'client.email(clientemail)',
                ],
                'companyinfo' => [
                    'company.id',
                    'company.name(companyname)',
                    'company.email(companyemail)',
                    'website',
                    'company.address(companyaddress)',
                ],
            ],
            [
                'client.id' => $clientid,
            ]
        );

        return $clientInfo[0];
    }
}
