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
            require_once __DIR__ . '/../../templates/nav.html.php';
            require_once __DIR__ . '/../../templates/home/designs.html.php';
        }
    }
}
