<?php

namespace Readers;

use DateTime;
use utilities\SerialRanker;

class OrdersReader extends Reader
{
    public function Read(bool $showAllOrders = false): array
    {
        $past_forty_days = new DateTime('-40 days');
        $date_ranges = [
            $past_forty_days->format('Y-m-d'),
            $this->now->format('Y-m-d')
        ];
        $whereParameters = [
            'date[<>]' => $date_ranges,
            'ORDER' => ['design.id' => 'DESC']
        ];

        if ($showAllOrders) {
            unset($whereParameters['date[<>]']);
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

    public function getEntityNames(array $entities)
    {
        foreach ($entities as $entity) {
            $entityResult = $this->database->select(
                $entity,
                [
                    'id',
                    'name'
                ]
            );
            $result[$entity] = $entityResult;
        }

        return $result;
    }

    private function bindOrRemoveAdditionalInfo(array $designs, bool $showAllOrders)
    {
        $serials = array_column($designs, 'serial');
        $designsRanker = new SerialRanker(max($serials));

        foreach ($designs as $design) {
            if ($showAllOrders) {
                unset($design['status'], $design['rush'], $design['serial']);

                $result[] = $design;

                continue;
            }

            $design['serial'] = $designsRanker->Rank($design['status'], $design['serial']);

            if ($design['status'] == 1) {
                $design['status'] = 'Completed';
            } elseif ($design['rush'] == 1) {
                $design['status'] = 'Rush';
            } else {
                $designDate = new DateTime($design['date']);

                $diff = $designDate->diff($this->now);
                $hoursPassed = $diff->h + ($diff->days*24);

                $design['status'] = ($hoursPassed > 24) ? 'Overdue' : 'Pending';
            }

            $result[] = $design;
        }

        return $result;
    }
}
