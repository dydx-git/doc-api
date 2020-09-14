<?php

class EmailSignStripper
{
    private $endpoint;
    private $key;
    private $headers;

    public function __construct() {
        $ini = parse_ini_file(__DIR__.'/../../credentials.ini');
        $this->endpoint = $ini['azureSignStripperEndpoint'];
        $this->key = $ini['azureSignStripperKey'];
        $this->headers = "Content-Type: application/json";
    }

    public function strip(string $message, string $email)
    {
        return $message;
        if (strlen($message) <= 1 || strlen($email) <= 1) return $message;

        $data = array (
            'msg' => $message,
            'email' => $email
        );

        $options = array (
            'http' => array (
                'header' => $this->headers,
                'method' => 'POST',
                'content' => json_encode($data)
            )
        );
        $context  = stream_context_create($options);

        $test = $this->endpoint . $this->key;
        $result = file_get_contents($test, false, $context);

        if ($result == false) {
            return $message;
        }

        return $result;
    }
}