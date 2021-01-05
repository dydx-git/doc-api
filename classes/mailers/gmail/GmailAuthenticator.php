<?php

use enums\Company;

require __DIR__ . '/vendor/autoload.php';

class GmailAuthenticator
{
    private GmailConnector $connector;
    private Company $company;

    public function __construct(Company $company)
    {
        $this->connector = new GmailConnector($company);
        $this->company = $company;

        if (!$this->connector->isConnected) {
            $this->connector->getUnauthenticatedData();
        }
    }

    public function getMessagesHelper()
    {
        $gmail = new GmailMessagesHelper($this->connector->getClient(), $this->company);
        return $gmail;
    }

    public function getThreadsHelper()
    {
        $gmail = new GmailThreadsHelper($this->connector->getClient(), $this->company);
        return $gmail;
    }
}
