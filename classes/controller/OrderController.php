<?php

namespace Controller;

use auth\Login;
use DateTime;
use Medoo\Medoo;
use Readers\OrdersReader;
use utilities\SerialRanker;

class OrderController extends Controller
{
    public function readAction($id = '', $idparent = '')
    {
        $ordersReader = new OrdersReader();

        $orders = ('all' == $idparent)
                    ? $ordersReader->Read($showAllorders = true)
                    : $ordersReader->Read($showAllorders = false);

        echo json_encode($orders);
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $pastFortyDays = new DateTime('-40 days');
        $designs = $this->database->select('design', 
        [
            'serial',
            'status'
        ], 
        [
            'date[>]' => $pastFortyDays->format('Y-m-d'),
            'ORDER' => ['design.id' => 'DESC']
        ]);

        $serials = array_column($designs, 'serial', 'status');

        $designsRanker = new SerialRanker($serials);
        $serialToAddAfter = $designsRanker->findLowestPendingDesignSerial() + 1;

        $result = $this->database->insert(
            'design',
            [
                'name' => $post['name'],
                'clientid' => $post['clientid'],
                'vendorid' => $post['vendorid'],
                'date' => (new DateTime())->format('Y-m-d'),
                'rush' => $post['rush'],
                'price' => $post['price'],
                'serial' => $serialToAddAfter - 1
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        // this is a terrible hack. The date that I'm getting from JS
        // is a day behind for some reason. So, this accomodates for that
        $date = (new DateTime($post['date']))->modify('+1 day');

        $result = $this->database->update(
            'design',
            [
                'name' => $post['name'],
                'clientid' => $post['clientid'],
                'vendorid' => $post['vendorid'],
                'date' => $date->format('Y-m-d H:i:s'),
                'price' => $post['price'],
                'rush' => $post['rush']
            ],
            [
                'id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }

    public function findDuplicateAction()
    {
        $fortyDaysAgo = new DateTime('-40 days');
        $now = new DateTime();

        $duplicates = $this->database->select(
            'design(mto)',
            [
                'name',
            ],
            Medoo::raw(
                'WHERE
                EXISTS (
                  SELECT
                    1
                  FROM
                    `design` mti
                  WHERE
                    mti.`name` = mto.`name`
                    AND mti.`clientid` = mto.`clientid`
                  LIMIT
                    1, 1
                )
                AND (`date` BETWEEN :baseDate AND :headDate)',
                [
                    ':baseDate' => $fortyDaysAgo->format('Y-m-d'),
                    ':headDate' => $now->format('Y-m-d'),
                ]
            )
        );
        $duplicates = array_unique(array_column($duplicates, 'name'));

        echo json_encode($duplicates);
    }

    public function deleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $this->database->delete('design', ['id' => $post['id']]);
    }

    public function toggleStatusAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $this->database->query(
            'UPDATE `design` SET `status` = IF(`status` = 1, 0, 1) WHERE `id` = :id',
            [
                ':id' => $post['id']
            ]
        );
    }

    public function reorderAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $this->database->update(
            'design',
            [
                'serial' => (int)$post['newData']
            ],
            [
                'id' => (int)$post['oldData']
            ]
        );
    }

    public function employeePendingReadAction()
    {
        $auth = new Login();

        // $employeeId = $auth->getCurrentEmployeeId();
        $employeeId = 4;

        $result = $this->database->select(
            'design', 
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]vendor' => ['vendorid' => 'id']
            ],
            [
                'design.name(design(name))',
                'price',
                'date',
                'client.name(clientname)',
                'vendor.name(vendorname)'
            ],
            [
                'status' => 0,
                'client.employeeid' => $employeeId,
                'ORDER' => ['design.id' => 'DESC']
            ]
        );

        echo json_encode($result);
    }
}
