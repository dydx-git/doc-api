<?php

namespace Readers;

use DateTime;
use enums\OrderStatus;
use utilities\SerialRanker;
use utilities\WorkTimeCalculator;

class OrdersReader extends Reader
{
    public function Read(bool $showAllOrders = false): array
    {
        $pastFortyDays = new DateTime('-40 days');
        $whereParameters = [
            'date[>]' => $pastFortyDays->format('Y-m-d H:i:s'),
            'ORDER' => ['design.serial' => 'DESC']
        ];

        if ($showAllOrders) {
            $whereParameters = [
                'ORDER' => ['design.date' => 'DESC']
            ];
        }

        $designData = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.id(designid)',
                'serial',
                'design.name(design(name))',
                'price',
                'status',
                'date',
                'rush',
                'clientid',
                'vendorid',
                'client.name(clientname)',
                'vendor.name(vendorname)'
            ],
            $whereParameters
        );

        return $this->bindOrRemoveAdditionalInfo($designData, $showAllOrders);
    }

    public function shouldRead(DateTime $lastFetched): bool
    {
        $lastUpdated = $this->database->select(
            'logs',
            'last_updated',
            [
                'table_name' => 'design',
                'ORDER' => ['id' => 'DESC'],
                'LIMIT' => 1
            ]
        );
        $lastUpdated = new DateTime(reset($lastUpdated));

        return $lastUpdated > $lastFetched;
    }

    public function readSelectedColumnsWithinThisMonth(array $columnsToInclude, $monthFromNow = '-1')
    {
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth($monthFromNow);

        return $this->database->select(
            'design',
            $columnsToInclude,
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ]
            ]
        );
    }

    private function bindOrRemoveAdditionalInfo(array $designs, bool $showAllOrders)
    {
        $designsRanker = new SerialRanker();

        foreach ($designs as $design) {
            if ($showAllOrders) {
                unset($design['status'], $design['rush'], $design['serial']);

                $result[] = $design;

                continue;
            }

            $design['serial'] = $designsRanker->Rank($design['status'], $design['serial']);

            if ($design['status'] == OrderStatus::DONE()) {
                $design['statusInfo'] = 'Completed';
            } elseif ($design['rush'] == OrderStatus::RUSH()) {
                $design['statusInfo'] = 'Rush';
            } else {
                $designDate = new DateTime($design['date']);

                $diff = $designDate->diff($this->now);
                $hoursPassed = $diff->h + ($diff->days * 24);

                $design['statusInfo'] = ($hoursPassed > 24) ? 'Overdue' : 'Pending';
            }

            $design['statusDesc'] = (int)$design['status'] !== 1 ? 'pending' : 'completed';

            $result[] = $design;
        }

        if (!$showAllOrders) {
            usort($result, function ($a, $b) {
                return $b['serial'] <=> $a['serial'];
            });
        }

        return $result;
    }
}
