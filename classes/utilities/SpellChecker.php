<?php

class SpellChecker
{
    private $endpoint;
    private $params;
    private $key;
    private $headers;

    public function __construct()
    {
        $ini = parse_ini_file(__DIR__ . '/../../../doc_includes/credentials.ini');
        $this->endpoint = $ini['bingSpellCheckEndpoint'] . 'bing/v7.0/spellcheck?';
        $this->params = 'mkt=en-us&mode=proof';
        $this->key = $ini['bingSpellCheckKey'];
        $this->headers = "Content-type: application/x-www-form-urlencoded\r\n" .
            "Ocp-Apim-Subscription-Key: $this->key\r\n";
    }

    public function check(string $text)
    {
        return $text;
        if (strlen($text) <= 1) {
            return $text;
        }

        $data = [
            'text' => urlencode($text)
        ];
        $options = [
            'http' => [
                'header' => $this->headers,
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        $context = stream_context_create($options);

        $result = file_get_contents($this->endpoint . $this->params, false, $context);

        if ($result == false) {
            return $text;
        }

        $result = json_decode($result);

        if (!property_exists($result, 'correctionType')) {
            return $text;
        }
        if ($result->correctionType !== 'High') {
            return $text;
        }

        $corrections = [];
        foreach ($result->flaggedTokens as $value) {
            $corrections[$value->token] = $value->suggestions[0]->suggestion;
        }

        return $corrections;
    }

    public function removeExtensions(string $text): string
    {
        return preg_replace('/\\.[^.\\s]{3,4}$/', '', $text);
    }

    public function getExtensions(string $text): string
    {
        $match = [];
        $result = preg_match('/\\.[^.\\s]{3,4}$/', $text, $match);
        if (!$result) {
            return '';
        }
        return $match[0];
    }
}
