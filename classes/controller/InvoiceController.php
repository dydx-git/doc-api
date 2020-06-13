<?php

namespace Controller;

use enums\Company;
use Readers\InvoicesReader;

class InvoiceController extends Controller
{
    public function readAction($id = '')
    {
        $invoicesReader = new InvoicesReader($this->pdo);

        $companyToEnums = [
            'bww' => Company::BWW(),
            'itec' => Company::ITEC(),
            'thread' => Company::THREAD()
        ];

        if (!array_key_exists($id, $companyToEnums)) {
            echo json_encode($invoicesReader->Read());
            return;
        }

        $companyEnum = $companyToEnums[$id];
        echo json_encode($invoicesReader->Read($companyEnum));
    }
}
