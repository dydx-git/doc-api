<?php

namespace Controller;

use DateTime;
use Medoo\Medoo;
use Readers\OrdersReader;

class OrderController extends Controller
{
    public function readAction($id = '', $idparent = '')
    {
        $ordersReader = new OrdersReader($this->pdo);
        
        $orders = ('all' == $idparent)
                    ? $ordersReader->Read($showAllorders = true)
                    : $ordersReader->Read($showAllorders = false);

        echo json_encode($orders);
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        
        $this->database->select(
            'design',
            [
                'name' => $post['name'],
                'clientid' => $post['clientid'],
                'vendorid' => $post['vendorid'],
                'date' => new DateTime(),
                'rush' => $post['rush'],
                'price' => $post['price']
            ]
        );
    }

    public function updateAction()
    {
        $this->database->update(
            'design',
            [
                'name' => $_POST['order_name'],
                'clientid' => $_POST['client_id'],
                'vendorid' => $_POST['vendor'],
                'date' => $_POST['date'],
                'price' => $_POST['price']
            ],
            [
                'id' => $_POST['id']
            ]
        );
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
        $this->database->delete('design', ['id' => $_POST['id']]);
    }

    public function toggleStatusAction()
    {
        $this->database->query(
            'UPDATE `design` SET `status` = `status` - 1 WHERE `id` = :id',
            [
                ':id' => $_POST['id']
            ]
        );
    }

    public function reorderAction()
    {
        foreach ($_POST['serialsDict'] as $rowId) {
            $this->database->debug()->update(
                'design',
                [
                    'serial' => $rowId['newData']
                ],
                [
                    'id' => $rowId['oldData']
                ]
            );
        }
    }
}
