<?php

namespace Controller;

use enums\Company;
use Readers\InvoicesReader;

class InvoiceController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == 'model') {
            $invoicesReader = new InvoicesReader($this->pdo);

            $companyToEnums = [
                'bww' => Company::BWW(),
                'itec' => Company::ITEC(),
                'thread' => Company::THREAD()
            ];

            if (!in_array($idparent, $companyToEnums)) {
                echo json_encode($invoicesReader->Read());

                return;
            }

            $companyEnum = $companyToEnums[$idparent];
            echo json_encode($invoicesReader->Read($companyEnum));
        } elseif ($id == 'view') {
            echo $this->twig->render('/nav.html', [
                'title' => 'Invoice Collection',
                'username' => $this->authenticator->get_username()
            ]);

            $companyToAction = [
                'bww' => "BWW's",
                'itec' => "iTec's",
                'thread' => "Thread's"
            ];

            if (!in_array($idparent, $companyToAction)) {
                echo $this->twig->render('/invoice/all-collection.html');

                return;
            }

            $companyAction = $companyToAction[$idparent];
            echo $this->twig->render('/invoice/collection.html', [
                'action' => $companyAction
            ]);
        }
    }
}
