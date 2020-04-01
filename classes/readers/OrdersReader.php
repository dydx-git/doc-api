<?php

namespace Readers;

use DatabaseTable;
use utilities\SerialRanker;

class OrdersReader extends Reader
{
    public function Read(bool $showAllOrders = false): array
    {
        $vendorsTable = new DatabaseTable($this->pdo, 'vendor', 'id');
        $vendors = $vendorsTable->read(['id', 'name']);

        $designsTable = new DatabaseTable($this->pdo, 'design', 'id');

        if ($showAllOrders) {
            $date_ranges = null;
        } else {
            $date_ranges = [$this->pastMonth, $this->now];
        }

        $designs = $designsTable->read(
            [
                'id', 'serial', 'name', 'price',
                'clientid', 'vendorid', 'status',
                'date', 'rush',
            ],
            $date_ranges,
            ['id', 'DESC']
        );

        $clientIdsInDesigns = array_column($designs, 'clientid');

        $clients = $this->clientsTable->findById(
            ['id', 'name'],
            ['id' => $clientIdsInDesigns]
        );

        return $this->bindClients($designs, $clients, $vendors, $showAllOrders);
    }

    public function getEntityNames(array $entities)
    {
        foreach ($entities as $entity) {
            $object = new DatabaseTable($this->pdo, $entity, 'id');
            $result[$entity] = $object->read(['id', 'name']);
        }

        return $result;
    }

    private function bindClients(
        array $designs,
        array $clients,
        array $vendors,
        bool $showAllOrders
    ) {
        $clientIds = array_column($clients, 'id');
        $vendorIds = array_column($vendors, 'id');
        $serials = array_column($designs, 'serial');

        $designsRanker = new SerialRanker(max($serials));

        foreach ($designs as $design) {
            $design['clientname'] = $clients[
                array_search($design['clientid'], $clientIds)]['name'];
            $design['vendorname'] = $vendors[
                array_search($design['vendorid'], $vendorIds)]['name'];

            if ($showAllOrders) {
                unset($design['status'], $design['rush'], $design['serial']);

                $result[] = $design;

                continue;
            }

            $design['serial'] = $designsRanker->Rank($design['status'], $design['serial']);

            $design['stat'] = (0 == $design['status']) ? 'pending' : 'completed';

            $rush = (1 == $design['rush']) ? 'rush/' : '';

            $design['statusImage']['imgPath'] = $rush.$design['status'].'.svg';
            $design['statusImage']['id'] = $design['id'];

            $result[] = $design;
        }

        return $result;
    }
}
