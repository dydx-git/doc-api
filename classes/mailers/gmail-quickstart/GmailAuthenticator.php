<?php

use enums\Company;

require __DIR__.'/vendor/autoload.php';

class GmailAuthenticator
{
    public function __construct()
    {
    }

    public function go()
    {
        $connector = new GmailConnector(Company::BWW());

        if ($connector->isConnected) {
            $gmail = new GmailClientHelper($connector->getClient());

            return $gmail->readUnreadEmails();
        }
        $connector->getUnauthenticatedData();
    }
}
