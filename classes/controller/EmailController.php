<?php

namespace Controller;

use enums\Company;
use GmailAuthenticator;
use NamedEntityRecognizer;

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
        $gmail = new GmailAuthenticator(Company::ITEC());
        $gmail = $gmail->getGmailClient();
        var_dump($gmail->verifyDesignEntry());
    }
}
