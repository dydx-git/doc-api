<?php

class NamedEntityRecognizer
{
    private $endpoint;
    private $key;
    private $headers;

    public function __construct() {
        $ini = parse_ini_file(__DIR__.'/../../credentials.ini');
        $this->endpoint = $ini['azureNEREndpoint'];
        $this->key = $ini['azureNERKey'];
        $this->headers = "Content-Type: application/json\r\n" .
        "Ocp-Apim-Subscription-Key: $this->key\r\n" . 
        "Accept: application/json\r\n";
    }

    public function recognize(string $emailMsg)
    {
        // return $message;
        // if (strlen($message) <= 1 || strlen($email) <= 1) return $message;

        $data = array (
            'documents' => [
                [
                    "id" => 1,
                    "language" => "en",
                    "text" => $emailMsg
                ]
            ]
        );

        $options = array (
            'http' => array (
                'header' => $this->headers,
                'method' => 'POST',
                'content' => json_encode($data)
            )
        );
        $context  = stream_context_create($options);

        $result = file_get_contents($this->endpoint, false, $context);

        if ($result == false) {
            return $emailMsg;
        }

        $result = json_decode($result);

        $textToRemove = [];
        $categoriesToRemove = ['Person', 'Organization', 'Address', 'Phone Number', 'Email', 'URL', 'Location'];
        foreach ($result->documents[0]->entities as $entity) {
            if (in_array($entity->category, $categoriesToRemove)) {
                $textToRemove[] = $entity->text;
            }
        }

        return $textToRemove;
    }
}