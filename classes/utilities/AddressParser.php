<?php

class AddressParser
{
    private $endpoint;
    private $key;
    private $headers;

    public function __construct()
    {
        $ini = parse_ini_file(__DIR__ . '/../../../doc_includes/credentials.ini');
        $this->endpoint = $ini['BingMapsEndpoint'];
        $this->key = $ini['BingMapsKey'];
        $this->headers = "Accept: application/json\r\n";
    }

    public function parse(string $address)
    {
        if (strlen($address) <= 1 || strlen($address) <= 1) {
            return $address;
        }

        $options = [
            'http' => [
                'header' => $this->headers,
                'method' => 'GET'
            ]
        ];

        $address = rawurlencode(rtrim($address, " ."));
        $requestUrl = $this->endpoint . "$address?includeNeighborhood=0&key=$this->key&strictMatch=1";

        $context = stream_context_create($options);

        $result = file_get_contents($requestUrl, false, $context);

        if ($result == false) {
            return $address;
        }

        $result = json_decode($result);

        $maxConfidenceLevel = $this->GetMaxConfidenceLevel($result->resourceSets[0]->resources);
        $parsedAddress = new stdClass();

        foreach ($result->resourceSets[0]->resources as $resource) {
            if (
                count($result->resourceSets) > 1 &&
                $resource->confidence != $maxConfidenceLevel ||
                ((array)$parsedAddress &&
                    isset($parsedAddress->locality) &&
                    !isset($resource->address->locality)) ||
                ((array)$parsedAddress &&
                    isset($parsedAddress->state) &&
                    !isset($resource->address->state))
            ) {
                continue;
            }

            $parsedAddress = $resource->address;
        }

        return [
            "city" => $parsedAddress->locality ?? "NotFound",
            "state" => (isset($parsedAddress->adminDistrict) && strlen($parsedAddress->adminDistrict) == 2) ? $parsedAddress->adminDistrict : (isset($parsedAddress->adminDistrict2) ? $parsedAddress->adminDistrict2 : "UnknownCity"),
            "zipCode" => $parsedAddress->postalCode ?? "00000",
            "address" => $parsedAddress->formattedAddress
        ];
    }

    private function GetMaxConfidenceLevel(array $resources)
    {
        $confidenceLevels = array_column($resources, "confidence");
        if (in_array("High", $confidenceLevels)) {
            return "High";
        }
        if (in_array("Medium", $confidenceLevels)) {
            return "Medium";
        }
        if (in_array("Low", $confidenceLevels)) {
            return "Low";
        }
    }
}
