<?php

class NamedEntityRecognizer
{
    private $endpoint;
    private $key;
    private $headers;

    public function __construct()
    {
        $ini = parse_ini_file(__DIR__ . '/../../../doc_includes/credentials.ini');
        $this->endpoint = $ini['azureNEREndpoint'] . 'text/analytics/v3.0/entities/recognition/general';
        $this->key = $ini['azureNERKey'];
        $this->headers = "Content-Type: application/json\r\n" .
            "Ocp-Apim-Subscription-Key: $this->key\r\n" .
            "Accept: application/json\r\n";
    }

    public function recognize(string $emailMsg)
    {
        if (strlen($emailMsg) <= 1 || strlen($emailMsg) <= 1) {
            return $emailMsg;
        }

        $data = [
            'documents' => [
                [
                    'id' => 1,
                    'language' => 'en',
                    'text' => $emailMsg
                ]
            ]
        ];

        $options = [
            'http' => [
                'header' => $this->headers,
                'method' => 'POST',
                'content' => json_encode($data)
            ]
        ];
        $context = stream_context_create($options);

        $result = file_get_contents($this->endpoint, false, $context);

        if ($result == false) {
            return $emailMsg;
        }

        $result = json_decode($result);

        $textToRemove = [];
        $categoriesToRemove = ['Person', 'Organization', 'Address', 'Phone Number', 'Email', 'URL', 'Location'];
        if (!$result) {
            return [];
        }
        foreach ($result->documents[0]->entities as $entity) {
            if (in_array($entity->category, $categoriesToRemove)) {
                $textToRemove[] = $entity->text;
            }
        }

        return $textToRemove;
    }
}
