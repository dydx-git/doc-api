<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;

class ScriptsReader extends Reader
{
    public function Read(int $id = null): array
    {
        $auth = new Login();

        // This custom where code needs to be replaced by authorized accessible scripts
        $whereParameter = [
            'ORDER' => 'id',
            'id[!]' => 16
        ];
        $employeeId = $auth->getCurrentEmployeeId();
        if ($employeeId == 8 || $employeeId == 9 || $auth->get_username() == "jelbert")
            unset($whereParameter['id[!]']);

        if ($id == null) {
            return $this->database->select('script', [
                'id',
                'title',
                'content' => Medoo::raw("SUBSTRING(content, 1, 180)"),
                'date'
            ], $whereParameter);
        }

        $scripts = $this->database->select('script', ['title', 'content', 'date'], ['id' => $id]);
        $script = reset($scripts);

        if ($auth->isUserAdmin()) return $script;

        $employeeEmail = $auth->getSanitizedEmail();

        $companyInfo = $this->database->select('company', [
            'name(companyname)',
            'address(companyaddress)',
            'website',
            'email(companyemail)'
        ], ['email' => $employeeEmail]);
        $companyInfo = reset($companyInfo);

        $employeeName = $auth->getCurrentEmployeeName();

        $infoVariables = [
            'EnterCompanyNameHere' => $companyInfo['companyname'],
            'EnterCompanyAddressHere' => $companyInfo['companyaddress'],
            'EnterCompanyWebsiteHere' => $companyInfo['website'],
            'EnterCompanyEmailHere' => $companyInfo['companyemail'],
            'EnterEmployeeName' => $employeeName
        ];

        foreach ($infoVariables as $infoReplace => $companyInfo) {
            $script['content'] = str_replace($infoReplace, $companyInfo, $script['content']);
        }

        return $script;
    }
}
