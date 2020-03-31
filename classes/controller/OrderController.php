<?php

namespace Controller;

use DatabaseTable;
use DateTime;
use Readers\OrdersReader;

class OrderController extends Controller
{
    private DatabaseTable $dbObject;

    public function __construct() {
        parent::__construct();
        $this->dbObject = new DatabaseTable($this->pdo, 'design', 'id');
    }

    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ('model' == $id) {
            $ordersReader = new OrdersReader($this->pdo);

            $orders = ('all' == $idparent)
                    ? $ordersReader->Read($showAllorders = true)
                    : $ordersReader->Read($showAllorders = false);

            echo json_encode($orders);

        } elseif ('view' == $id) {

            echo $this->twig->render('/nav.html', [
                'title' => 'Orders',
                'username' => $this->authenticator->get_username(),
            ]);

            $template_path = ('all' == $idparent)
                           ? '/home/all-designs.html'
                           : '/home/designs.html';

            echo $this->twig->render($template_path);
        }
    }

    public function createAction($id = '', $idparent = '', $event = '')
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

    public function updateAction($id = '', $idparent = '', $event = '')
    {
        $this->dbObject->update([
            'id' => $_POST['id'],
            'name' => $_POST['order_name'],
            'clientid' => $_POST['client_id'],
            'vendorid' => $_POST['vendor'],
            'date' => $_POST['date'],
            'price' => $_POST['price']
        ]);
    }

    public function findDuplicateAction($id = '', $idparent = '', $event = '')
    {
        $duplicate = $this->dbObject->findDuplicate();
        $duplicate = array_unique(array_column($duplicate, 'name'));

        echo json_encode($duplicate);
    }


    public function deleteAction($id = '', $idparent = '', $event = '')
    {
        $this->dbObject->delete($_POST['id']);
    }

    public function toggleStatusAction($id = '', $idparent = '', $event = '')
    {
        $this->dbObject->status($_POST['id']);
    }
}
