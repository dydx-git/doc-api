<?php

namespace Writers;

use DateTime;
use Medoo\Medoo;
use models\Invoice;
use Readers\InvoicesReader;

class InvoicesWriter extends Writer
{
    public function Write(): bool
    {
        $invoiceReader = new InvoicesReader();
        if ($invoiceReader->invoiceExists()) {
            echo json_encode('invoice has already been generated');
            return false;
        }

        $revenueData = $this->calculateRevenuePerClient();
        $invoicingData = $this->addDateAndServiceCharges($revenueData);

        if (!$invoiceReader->invoiceExists()) {
            $result = $this->database->insert(
                'invoice',
                $invoicingData
            );

            return $result->rowCount() !== 0 ? true : false;
        }
    }

    public function WriteOrUpdateSingleInvoice(int $clientid, DateTime $yearMonth = null): bool
    {
        $invoiceReader = new InvoicesReader();
        if (!$invoiceReader->invoiceExists(null, $yearMonth)) {
            return false;
        }

        $clientRevenueData = $this->calculateRevenuePerClient($clientid, $yearMonth);

        if (!$clientRevenueData) {
            return false;
        }

        $invoicingData = $this->addDateAndServiceCharges($clientRevenueData, $yearMonth);

        $invoiceReader = new InvoicesReader();
        $invoiceId = $invoiceReader->invoiceExists($clientid, $yearMonth);

        if (!$invoiceId) {
            $result = $this->database->insert(
                'invoice',
                $invoicingData
            );
        } else {
            $result = $this->database->update(
                'invoice',
                $invoicingData,
                [
                    'id' => $invoiceId,
                ]
            );
        }

        return true;
    }

    private function calculateRevenuePerClient(int $clientid = null, DateTime $yearMonth = null)
    {
        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
            ],
            [
                'amount' => Medoo::raw('SUM(`price`)'),
                'clientid',
                'paym',
            ],
            Medoo::raw(
                'WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth' .
                    Invoice::getRawQueryAddition($clientid) .
                    ' GROUP BY `clientid`',
                Invoice::getRawParameters($clientid, $yearMonth)
            )
        );
    }

    private function addDateAndServiceCharges(array $revenueData, DateTime $yearMonth = null)
    {
        $timePeriod = $yearMonth ?? new DateTime('-1 month');

        $paymCharges = $this->database->select(
            'paym',
            [
                'id',
                'tc',
            ],
        );
        $paymCharges = array_column($paymCharges, 'tc', 'id');

        foreach ($revenueData as $data) {
            $transactionCharge = $paymCharges[$data['paym']];
            $amount = $data['amount'];
            $data['date'] = $timePeriod->format('Y-m-02');
            $data['awss'] = round($amount + ($amount * $transactionCharge / 100), 2);
            unset($data['paym']);
            $invoicingData[] = $data;
        }

        if (count($invoicingData) <= 1) {
            return $invoicingData[0] ?? $invoicingData;
        }

        return $invoicingData;
    }
}
