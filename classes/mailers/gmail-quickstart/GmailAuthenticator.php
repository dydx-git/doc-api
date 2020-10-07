<?php

use enums\Company;

require __DIR__ . '/vendor/autoload.php';

class GmailAuthenticator
{
    private GmailClientHelper $gmail;

    public function __construct(Company $company)
    {
        $connector = new GmailConnector($company);

        if (!$connector->isConnected) {
            $connector->getUnauthenticatedData();
        }
        $this->gmail = new GmailClientHelper($connector->getClient(), $company);
    }

    public function getGmailClient()
    {
        return $this->gmail;
    }
}
