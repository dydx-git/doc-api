<?php

namespace Readers;

use Medoo\Medoo;

class VendorsReader extends Reader
{
    public function read(bool $includePendingItemsCount = false): array
    {
        if ($includePendingItemsCount) {
            $data = $this->database->select(
                'design',
                [
                    '[><]vendor' => ['vendorid' => 'id'],
                    '[><]department' => ['vendor.deptid' => 'id'],
                ],
                [
                    'onlyPendingCount' => Medoo::raw('COUNT((`design`.`status` = 0 AND `design`.`rush` = 0) or null)'),
                    'rushCount' => Medoo::raw('COUNT((`design`.`status` = 0 AND `design`.`rush` = 1) or null)'),
                    'allCount' => Medoo::raw('COUNT(`design`.`id`)'),
                    'vendor.id(value)',
                    'vendor.name(label)',
                    'department.name(dept)',
                    'vendor.max_capacity(capacity)'
                ],
                [
                    'GROUP' => ['vendor.id', 'department.name']
                ]
            );
            for ($i = 0; $i < count($data); $i++) {
                if ($data[$i]['onlyPendingCount'] + $data[$i]['rushCount'] >= $data[$i]['capacity']) {
                    $data[$i]['count'] = 0;
                    $data[$i]['badge'] = "🚫";
                    continue;
                }
                $data[$i]['count'] = 0 - ($data[$i]['onlyPendingCount'] + $data[$i]['rushCount'] * 2);
                $data[$i]['count'] -= $data[$i]['allCount'] > 10 ? 5 : 0;
                $data[$i]['badge'] = "P: " . $data[$i]['onlyPendingCount'] . ", R: " . $data[$i]['rushCount'];
            }
            array_multisort(array_column($data, 'count'), SORT_ASC, $data);
            return $data;
        }

        $reader = new EntitiesReader();
        return $reader->read('vendor');
    }
}
