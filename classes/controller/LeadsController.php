<?php

namespace Controller;

use enums\Company;
use Readers\InvoicesReader;
use Readers\LeadsReader;
use Writers\LeadsWriter;

class LeadsController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        $leadsReader = new LeadsReader();
        $data = $leadsReader->Read();
        $data = reset($data); // gets the first element in the array
        echo $data ? $data['content'] : '';
    }

    public function writeAction($id = '', $idparent = '', $event = '')
    {
        $post = file_get_contents('php://input');

        $leadsWriter = new LeadsWriter();
        echo json_encode($leadsWriter->Write($post));
    }
}
