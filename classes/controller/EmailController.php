<?php

namespace Controller;

class InvoiceController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }
}
