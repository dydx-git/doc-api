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

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function readAction($id = '', $idparent = '', $event = '')
    {
    }

    public function collectMonthlyThreads()
    {
    }

    public function sendInvoiceAction()
    {
        var_dump($_POST['pdfFile']);
    }

    public function sendReminderEmailsAction()
    {
        $reminderMailer = new ReminderMailer();

        $reminderMailer->send();
    }

    public function authAction()
    {
        $company = new Company(1);
        $auth = new GmailAuthenticator($company);
    }
}
