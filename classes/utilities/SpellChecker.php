<?php

use function PHPSTORM_META\type;

class SpellChecker
{
    private $endpoint;
    private $params;
    private $key;
    private $headers;

    public function __construct() {
        $test = __DIR__.'/../../credentials.ini';
        $ini = parse_ini_file($test);
        $this->endpoint = $ini['bingSpellCheckEndpoint'] . '/bing/v7.0/spellcheck?';
        $this->params = 'mkt=en-us&mode=spell';
        $this->key = $ini['bingSpellCheckKey'];
        $this->headers = "Content-type: application/x-www-form-urlencoded\r\n" .
	    "Ocp-Apim-Subscription-Key: $this->key\r\n";
    }

    public function check(string $text)
    {
        if (strlen($text) <= 1) return $text;

        $data = array (
            'text' => urlencode($text)
        );
        $options = array (
            'http' => array (
                'header' => $this->headers,
                'method' => 'POST',
                'content' => http_build_query($data)
            )
        );
        $context  = stream_context_create($options);

        sleep(1);
        $result = file_get_contents($this->endpoint . $this->params, false, $context);

        if ($result == false) {
            return $text;
        }

        $result = json_decode($result);
        
        if (!property_exists($result, 'correctionType')) return $text;
        if ($result->correctionType !== 'High') return $text;

        $corrections = [];
        foreach ($result->flaggedTokens as $value) {
            $corrections[$value->token] = $value->suggestions[0]->suggestion;
        }
        
        return $corrections;
    }
}
