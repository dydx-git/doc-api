<?php

namespace Controller;

use enums\Company;
use Generators\InvoicePdfGenerator;
use Readers\InvoicesReader;

class InvoiceController extends Controller
{
    public function readAction($id = '')
    {
        $invoicesReader = new InvoicesReader($this->pdo);

        $companyToEnums = [
            'bww' => Company::BWW(),
            'itec' => Company::ITEC(),
            'thread' => Company::THREAD(),
        ];

        if (!array_key_exists($id, $companyToEnums)) {
            echo json_encode($invoicesReader->Read());

            return;
        }

        $companyEnum = $companyToEnums[$id];
        echo json_encode($invoicesReader->Read($companyEnum));
    }

    public function generateAction($id = '', $idparent = null)
    {
        $generator = new InvoicePdfGenerator($this->twig);
        $generator->generate($id, $idparent);
    }

    public function getBillableClients()
    {
        $reader = new InvoicesReader();
        echo json_encode($reader->getCurrentMonthBillableClients());
    }
}
