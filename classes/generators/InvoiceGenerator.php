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

    public function getFullSpecificMonthInfoOfAClient(int $clientid, DateTime $yearMonth = null)
    {
        $timePeriod = $yearMonth ?? new DateTime('-1 month');

        $designs = $this->database->select(
            'design',
            [
                'design.name(designname)',
                'price',
                'date',
                'amount_paid' => Medoo::raw('TRUNCATE(price * pct_paid / 100, 2)')
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth
                    AND design.clientid = :clientid',
                [
                    ':previousMonth' => $timePeriod->format('Ym'),
                    ':clientid' => $clientid,
                ]
            )
        );

        if (!$designs) {
            return false;
        }

        $designsWithSomePercentOfAmountPaid = array_values(array_filter(
            $designs,
            function ($design) {
                return ($design['amount_paid'] != 0);
            }
        ));

        $invoicingInfo = $this->getClientAndCompanyInfo($clientid);
        $invoicingInfo['designinfo'] = $designs;

        $invoicingInfo['designInfoOfPctPaid'] = $designsWithSomePercentOfAmountPaid;

        // writing/updating to database the new/revised invoice data
        $invoicesWriter = new InvoicesWriter();

        if ($invoicesWriter->WriteOrUpdateSingleInvoice($clientid, $yearMonth)) {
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
                    'client.id(clientid)',
                    'client.name(clientname)',
                    'client.address(clientaddress)',
                    'paym',
                    'phone',
                    'istcrequired',
                    'client.email(clientemail)',
                ],
                'companyinfo' => [
                    'company.id(companyid)',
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
