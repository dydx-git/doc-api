<?php

namespace Controller;

use enums\Company;
use Models\InvoicesReader;

class InvoiceController extends Controller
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
                    echo json_encode($ordersReader->Read()); // since no company is provided, all invoices will be echoed
                    break;
            }
        } elseif ($id == "view") {
            echo $this->twig->render('/nav.html', [
                'title' => 'Invoice Collection',
                'username' => $this->authenticator->get_username()
            ]);
            
            switch ($idparent) {
                case 'bww':
                    echo $this->twig->render('/invoice/collection.html', [
                        'action' => "BWW's"
                    ]);
                    break;

                case 'itec':
                    echo $this->twig->render('/invoice/collection.html', [
                        'action' => "iTec's"
                    ]);
                    break;

                case 'thread':
                    echo $this->twig->render('/invoice/collection.html', [
                        'action' => "Thread's"
                    ]);
                    break;
                
                default:
                    echo $this->twig->render('/invoice/all-collection.html');
                    break;
            }
        }
    }
}
