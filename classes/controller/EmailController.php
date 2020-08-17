<?php

namespace Controller;

use GmailAuthenticator;

class EmailController extends Controller
{
    public function __construct()
    {
    }

    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }

    public function createDraftAction()
    {
        $gmail = new GmailAuthenticator();
        echo '<!DOCTYPE html><html>';
        echo $gmail->go();
        echo '</html>';
    }
}
