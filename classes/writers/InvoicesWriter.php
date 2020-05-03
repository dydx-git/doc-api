<?php

namespace Writers;

use DateTime;
use Medoo\Medoo;

class InvoicesWriter extends Writer
{
    public function Write(): bool
    {
        $previousMonth = new DateTime('-1 month');

        $revenueData = $this->calculateRevenueLastMonthPerClient();

        $invoicingData = $this->addDateAndServiceCharges($revenueData);

        if (!$this->invoiceExists()) {
            $this->database->insert(
                'invoice',
                $invoicingData
            );

            return true;
        }

        return false;
    }

    public function WriteOrUpdateSingleInvoice(int $clientid): bool
    {
        $clientRevenueData = $this->calculateRevenueLastMonthPerClient($clientid);

        if (!$clientRevenueData) {
            return false;
        }

        $invoicingData = $this->addDateAndServiceCharges($clientRevenueData);

        $invoiceId = $this->invoiceExists($clientid);

        if (!$invoiceId) {
            $this->database->insert(
                'invoice',
                $invoicingData
            );
        } else {
            $this->database->update(
                'invoice',
                $invoicingData,
                [
                    'id' => $invoiceId[0]
                ]
            );
        }

        return true;
    }

    private function calculateRevenueLastMonthPerClient(int $clientid = null)
    {
        return $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id']
            ],
            [
                'amount' => Medoo::raw('SUM(`price`)'),
                'clientid',
                'paym'
            ],
            Medoo::raw(
                "WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth
                    {$this->getRawQueryAddition($clientid)}
                    GROUP BY `clientid`",
                $this->getRawParameters($clientid)
            )
        );
    }

    private function addDateAndServiceCharges(array $revenueData)
    {
        $previousMonth = new DateTime('-1 month');

        $transactionSheet = [
            'pp' => 2.9,
            'cc' => 2.39,
            'tc' => 2.9
        ];

        foreach ($revenueData as $data) {
            $transactionCharge = $transactionSheet[$data['paym']] ?? 2.9;
            $amount = $data['amount'];
            $data['date'] = $previousMonth->format('Y-m-02');
            $data['awss'] = round($amount + ($amount * $transactionCharge / 100), 2);
            unset($data['paym']);
            $invoicingData[] = $data;
        }

        if (count($invoicingData) <= 1) {
            return $invoicingData[0] ?? $invoicingData;
        }

        return $invoicingData;
    }

    private function getRawQueryAddition(int $clientid = null)
    {
        if (!is_null($clientid)) {
            return ' AND clientid = :clientid ';
        } else {
            return '';
        }
    }

    private function getRawParameters(int $clientid = null)
    {
        $previousMonth = new DateTime('-1 month');

        if (!is_null($clientid)) {
            return [
                ':previousMonth' => $previousMonth->format('Ym'),
                ':clientid' => $clientid ?? ''
            ];
        } else {
            return [
                ':previousMonth' => $previousMonth->format('Ym')
            ];
        }
    }

    private function invoiceExists(int $clientid = null)
    {
        $data = $this->database->select(
            'invoice',
            [
                'id'
            ],
            Medoo::raw(
                "WHERE
                    EXTRACT(YEAR_MONTH FROM `date`) = :previousMonth
                    {$this->getRawQueryAddition($clientid)}",
                $this->getRawParameters($clientid)
            )
        );

        return $data;
    }
}
