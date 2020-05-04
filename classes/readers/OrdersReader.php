<?php

namespace Readers;

use DateTime;
use utilities\SerialRanker;

class OrdersReader extends Reader
{
    public function Read(bool $showAllOrders = false): array
    {
        $past_forty_days = new DateTime('-40 days');
        $date_ranges = $showAllOrders ? null : [$past_forty_days, $this->now];

        $designData = $this->database->select(
            'design',
            [
                '[<>]client' => ['clientid' => 'id'],
                '[<>]vendor' => ['vendorid' => 'id']
            ],
            [
                'id(designid)',
                'serial',
                'name(design(name))',
                'price',
                'status',
                'date',
                'rush',
                'clientid',
                'vendorid',
                'client.name(clientname)',
                'vendor.name(vendorname)'
            ],
            [
                'date[<>]' => $date_ranges,
                'ORDER' => ['id' => 'DESC']
            ]
        );

        return $this->bindAdditionalInfo($designData, $showAllOrders);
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

    private function bindAdditionalInfo(array $designs, bool $showAllOrders)
    {
        $serials = array_column($designs, 'serials');
        $designsRanker = new SerialRanker(max($serials));

        foreach ($designs as $design) {
            if ($showAllOrders) {
                unset($design['status'], $design['rush'], $design['serial']);

                $result[] = $design;

                continue;
            }

            $design['serial'] = $designsRanker->Rank($design['status'], $design['serial']);

            $design['stat'] = (0 == $design['status']) ? 'pending' : 'completed';

            $rush = (1 == $design['rush']) ? 'rush/' : '';

            $design['statusImage']['imgPath'] = $rush . $design['status'] . '.svg';
            $design['statusImage']['id'] = $design['id'];

            $result[] = $design;
        }

        return $result;
    }
}
