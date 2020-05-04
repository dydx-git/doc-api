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

        if ('model' == $id) {
            $orders = ('all' == $idparent)
                    ? $ordersReader->Read($showAllorders = true)
                    : $ordersReader->Read($showAllorders = false);

            echo json_encode($orders);
        } elseif ('view' == $id) {
            echo $this->twig->render('/nav.html', [
                'title' => 'Orders',
                'username' => $this->authenticator->get_username(),
            ]);

            $entities = $ordersReader->getEntityNames(['vendor', 'client']);

            $template_path = ('all' == $idparent)
                           ? '/home/all-designs.html'
                           : '/home/designs.html';

            echo $this->twig->render($template_path, [
                'vendors' => $entities['vendor'],
                'clients' => $entities['client'],
            ]);
        }
    }

    public function createAction()
    {
        $this->database->select(
            'design',
            [
                'name' => $_POST['order_name'],
                'clientid' => $_POST['client_id'],
                'vendorid' => $_POST['vendor'],
                'date' => new DateTime(),
                'rush' => $_POST['rush'],
                'price' => $_POST['price']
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
