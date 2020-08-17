<?php

class GmailClientHelper
{
    protected Google_Client $client;

    public function __construct($client)
    {
        $this->client = $client;
    }

    public function readLabels()
    {
        $service = new Google_Service_Gmail($this->client);

        // Print the labels in the user's account.
        $user = 'me';
        $results = $service->users->getProfile($user);
        var_dump($results);
        // if (0 == count($results->getLabels())) {
        //     echo "No labels found.\n";
        // } else {
        //     echo "Labels:\n";
        //     foreach ($results->getLabels() as $label) {
        //         printf("- %s\n", $label->getName());
        //     }
        // }
    }
}
