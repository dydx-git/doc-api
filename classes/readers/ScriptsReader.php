<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;

class ScriptsReader extends Reader
{
    public function Read(int $id = null): array
    {
        if ($id == null) {
            return $this->database->select('script', [
                'id',
                'title',
                'content' => Medoo::raw("SUBSTRING(content, 1, 180)"),
                'date'
            ]);
        }

        $scripts = $this->database->select('script', ['title', 'content', 'date'], ['id' => $id]);
        $script = reset($scripts);

        $auth = new Login();
        $employeeEmail = $auth->getSanitizedEmail();

        $companyInfo = $this->database->select('company', [
            'name(companyname)',
            'address(companyaddress)',
            'website',
            'email(companyemail)'
        ], ['email' => $employeeEmail]);
        $companyInfo = reset($companyInfo);

        $infoVariables = [
            'EnterCompanyNameHere' => $companyInfo['companyname'],
            'EnterCompanyAddressHere' => $companyInfo['companyaddress'],
            'EnterCompanyWebsiteHere' => $companyInfo['website'],
            'EnterCompanyEmailHere' => $companyInfo['companyemail'],
        ];

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $script['content'] = str_replace($infoReplace, $companyInfo, $script['content']);
        }

        return $script;
    }
}
