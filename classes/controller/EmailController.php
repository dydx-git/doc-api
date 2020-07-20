<?php

namespace Controller;

class EmailController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }
}
