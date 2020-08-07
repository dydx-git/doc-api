<?php

namespace Controller;

use Google_Service_Gmail;
use mailers\GmailClient;

class EmailController extends Controller
{
    public function __construct()
    {
        include_once __DIR__.'/../mailers/gmail-quickstart/quickstart.php';
        // Get the API client and construct the service object.
        $this->client = getClient();
        $this->service = new Google_Service_Gmail($this->client);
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
        $gmail = new GmailClient();
        $gmail->createDraft($this->service, 'me', 'This is a test');
    }
}
