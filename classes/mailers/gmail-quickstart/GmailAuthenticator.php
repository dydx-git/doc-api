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
        $connector = new GmailConnector(Company::THREAD());

        if (!$connector->isConnected) {
            $connector->getUnauthenticatedData();
        }
        $gmail = new GmailClientHelper($connector->getClient());

        return $gmail->isEmailSentThisWeek('calah@cottoncargo.com');
    }
}
