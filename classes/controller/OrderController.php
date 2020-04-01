<?php

namespace Controller;

use DatabaseTable;
use DateTime;
use Readers\OrdersReader;

class OrderController extends Controller
{
    private DatabaseTable $dbObject;

    public function __construct()
    {
        parent::__construct();
        $this->dbObject = new DatabaseTable($this->pdo, 'design', 'id');
    }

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
        $this->dbObject->insert([
            'name' => $_POST['order_name'],
            'clientid' => $_POST['client_id'],
            'vendorid' => $_POST['vendor'],
            'date' => new DateTime(),
            'rush' => $_POST['rush'],
            'price' => $_POST['price'],
        ]);
    }

    public function updateAction()
    {
        $this->dbObject->update([
            'id' => $_POST['id'],
            'name' => $_POST['order_name'],
            'clientid' => $_POST['client_id'],
            'vendorid' => $_POST['vendor'],
            'date' => $_POST['date'],
            'price' => $_POST['price'],
        ]);
    }

    public function findDuplicateAction()
    {
        $duplicate = $this->dbObject->findDuplicate();
        $duplicate = array_unique(array_column($duplicate, 'name'));

        echo json_encode($duplicate);
    }

    public function deleteAction()
    {
        $this->dbObject->delete($_POST['id']);
    }

    public function toggleStatusAction()
    {
        $this->dbObject->status($_POST['id']);
    }

    public function reorderAction()
    {
        foreach ($_POST['serialsDict'] as $rowId) {
            $this->dbObject->update([
                'id' => $rowId['oldData'],
                'serial' => $rowId['newData'],
            ]);
        }
    }
}
