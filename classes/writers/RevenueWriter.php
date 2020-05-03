<?php

namespace Writers;

use DateTime;
use Medoo\Medoo;

class RevenueWriter extends Writer
{
    public function Write(): bool
    {
        $previousMonth = new DateTime('-1 month');
        $revenueByCompany = $this->calculateLastMonthRevenueFromInvoices();

        if (!$revenueByCompany) {
            return false;
        }

        $lastMonthRevenue = $this->lastMonthRevenueExists();

        if ($lastMonthRevenue) {
            foreach ($revenueByCompany as $revenue) {
                $insert = $this->database->update(
                    'revenue',
                    [
                        'revenue' => $revenue['sum']
                    ],
                    [
                        'id' => $lastMonthRevenue[$revenue['companyid']]
                    ]
                );

                if ($insert->rowCount() == 0) {
                    return false;
                }
            }
        } else {
            foreach ($revenueByCompany as $revenue) {
                $insert = $this->database->insert(
                    'revenue',
                    [
                        'companyid' => $revenue['companyid'],
                        'revenue' => $revenue['sum'],
                        'date' => $previousMonth->format('Y-m-02')
                    ],
                    [
                        'id' => $lastMonthRevenue[$revenue['companyid']]
                    ]
                );

                if ($insert->rowCount() == 0) {
                    return false;
                }
            }
        }

        return true;
    }

    private function calculateLastMonthRevenueFromInvoices()
    {
        $previousMonth = new DateTime('-1 month');

        return $this->database->select(
            'invoice',
            [
                '[><]client' => ['clientid' => 'id'],
            ],
            [
                'companyid',
                'sum' => Medoo::raw('SUM(invoice.amount)'),
                'date' => Medoo::raw(
                    'DATE_FORMAT(date, \'%Y-%m-02\')'
                )
            ],
            Medoo::raw(
                'WHERE
                EXTRACT(YEAR_MONTH FROM invoice.date) = :previousMonth
                GROUP BY companyid',
                [
                    ':previousMonth' => $previousMonth->format('Ym')
                ]
            )
        );
    }

    private function lastMonthRevenueExists()
    {
        $previousMonth = new DateTime('-1 month');
        $lastRevenue = $this->database->select(
            'revenue',
            [
                'id',
                'companyid',
                'revenueDate' => Medoo::raw(
                    'DATE_FORMAT(date, \'%Y-%m-02\')'
                )
            ],
            Medoo::raw(
                'HAVING revenueDate = :previousMonth',
                [
                    ':previousMonth' => $previousMonth->format('Y-m-02')
                ]
            )
        );

        if (count($lastRevenue) != 3) {
            return false;
        }

        return array_column($lastRevenue, 'id', 'companyid');
    }
}
