<?php

namespace Controller;

use enums\Company;
use Models\InvoicesReader;

class Invoice extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == "model") {
            $ordersReader = new InvoicesReader($this->pdo);

            switch ($idparent) {
                case 'bww':
                    echo json_encode($ordersReader->Read(Company::BWW()));
                    break;

                case 'itec':
                    echo json_encode($ordersReader->Read(Company::ITEC()));
                    break;

                case 'thread':
                    echo json_encode($ordersReader->Read(Company::THREAD()));
                    break;
                
                default:
                    echo json_encode($ordersReader->Read());
                    break;
            }
        } elseif ($id == "view") {
            require_once __DIR__ . '/../../templates/nav.html.php';
            require_once __DIR__ . '/../../templates/home/designs.html.php';
        }
    }
}
