<?php

namespace Controller;

use enums\Company;
use Readers\InvoicesReader;
use Writers\LeadsWriter;

class LeadsController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        
    }

    public function writeAction($id = '', $idparent = '', $event = '')
    {
        $post = file_get_contents('php://input');

        $leadsWriter = new LeadsWriter();
        return $leadsWriter->Write($post);
    }
}