<?php

namespace Controller;
use Models\OrdersReader;

class OrderController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == "model") {
            $ordersReader = new OrdersReader($this->pdo);
            echo json_encode($ordersReader->Read());
        } elseif ($id == "view") {
            echo $this->twig->render('/nav.html', [
                'title' => 'Orders',
                'username' => $this->authenticator->get_username()
            ]);
            echo $this->twig->render('/home/designs.html');
        }
    }
}
