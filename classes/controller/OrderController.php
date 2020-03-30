<?php

namespace Controller;
use Models\OrdersReader;

class OrderController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == "model") {
            $ordersReader = new OrdersReader($this->pdo);

            $orders = ($idparent == 'all') 
                    ? $ordersReader->Read($showAllorders = true)
                    : $ordersReader->Read($showAllorders = false);
                            
            echo json_encode($orders); 
            
        } elseif ($id == "view") {
            echo $this->twig->render('/nav.html', [
                'title' => 'Orders',
                'username' => $this->authenticator->get_username()
            ]);

            $template_path = ($idparent == 'all') 
                           ? '/home/all-designs.html' 
                           : '/home/designs.html';

            echo $this->twig->render($template_path);
        }
    }
}
