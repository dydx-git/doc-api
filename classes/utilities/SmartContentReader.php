<?php

namespace Utilities;

use auth\Login;
use DatabaseConnector;
use Medoo\Medoo;
use models\ContentReadResult;
use models\KeyValue;
use Readers\CompaniesReader;

class SmartContentReader
{
    public string $id;
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function Read(string $content): string
    {
        $companiesReader = new CompaniesReader();
        $companyInfo = $companiesReader->getCompanyFromCurrentEmployee();

        $auth = new Login();

        $infoVariables = [
            'EnterCompanyNameHere' => $companyInfo['companyname'],
            'EnterCompanyAddressHere' => $companyInfo['companyaddress'],
            'EnterCompanyWebsiteHere' => $companyInfo['website'],
            'EnterCompanyEmailHere' => $companyInfo['companyemail'],
            'EnterEmployeeName' => $auth->getCurrentEmployeeName()
        ];

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $content = str_replace($infoReplace, $companyInfo, $content);
        }

        return $content;
    }

    public function Parse($content, $valuesMap = []): ContentReadResult
    {
        // regex to get characters between ${ and }
        $regex = '/\${(.*?)}/';
        $matches = [];
        if (!preg_match_all($regex, $content, $matches)) {
            return new ContentReadResult($content, []);
        }

        $variables = $this->parseForVariables($matches, $valuesMap);
        $content = $this->parseContent($content, $variables);

        return new ContentReadResult($content, $variables);
    }

    private function parseForVariables($matches, $valuesMap): array
    {
        $fullMatches = $matches[0];
        $parsedMatches = $matches[1];

        $variables = [];
        foreach ($parsedMatches as $i => $match) {
            if (!str_contains($match, '=')) {
                $match .= '=';
            }
            $rawKey = $this->id . $fullMatches[$i];
            [$key, $value] = explode('=', $match);
            if (array_key_exists($rawKey, $valuesMap)) {
                $value = $valuesMap[$rawKey]['value'];
            }
            $variables[$rawKey] = new KeyValue($key, $value);
        }
        return $variables;
    }

    private function parseContent(string $content, $variables): string
    {
        $variables = $this->getCurrentVariables($variables);
        foreach ($variables as $key => $variable) {
            $content = str_replace($key, $variable->value, $content);
        }

        return $content;
    }

    private function getCurrentVariables($variables): array
    {
        $currentVariables = [];
        foreach ($variables as $key => $variable) {
            $variableId = substr($key, 0, strpos($key, '$'));
            if ($variableId == $this->id) {
                $currentVariables['$' . substr($key, strpos($key, '$') + 1)] = $variable;
            }
        }

        return $currentVariables;
    }
}
