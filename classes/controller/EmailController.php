<?php

namespace Controller;

use DatabaseConnector;
use enums\Company;
use GmailAuthenticator;
use GmailClientHelper;
use Medoo\Medoo;
use ReminderMailer;

class EmailController extends Controller
{
    protected Medoo $database;
    private GmailClientHelper $gmail;

    public function __construct()
    {
        $gmail = new GmailAuthenticator(Company::ITEC());
        $this->gmail = $gmail->getGmailClient();

        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }

    public function sendReminderEmailsAction()
    {
        $reminderMailer = new ReminderMailer();

        var_dump($reminderMailer->getClientsToEmail());
    }
}
