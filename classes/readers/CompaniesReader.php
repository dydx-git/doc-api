<?php

namespace Readers;

use auth\Login;
use enums\Company;

class CompaniesReader extends Reader
{
    public function Read(bool $onlyIncludeFronts = true): array
    {
        $whereParameters = $onlyIncludeFronts ? ['id[!]' => Company::ALIKHAN()->getValue()] : [];
        $companies = $this->database->select(
            'company',
            [
                'id',
                'name',
                'email',
                'address',
                'website'
            ],
            $whereParameters
        );

        $dataById = [];
        foreach ($companies as $company) {
            $dataById[$company['id']] = $company;
        }

        return $dataById;
    }


    public function getCompanyFromOrderId(int $id): array
    {
        $result = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
            ],
            [
                'company.id(id)',
                'company.name(companyname)',
                'company.email(companyemail)',
                'company.address(companyaddress)',
                'company.website'
            ],
            [
                'design.id' => $id
            ]
        );
        return reset($result);
    }

    public function getCompanyFromClientId(int $id): array
    {
        $result = $this->database->select(
            'client',
            [
                '[>]company' => ['companyid' => 'id']
            ],
            [
                'company.id',
                'company.name(companyname)',
                'company.email(companyemail)',
                'company.address(companyaddress)',
                'company.website'
            ],
            [
                'client.id' => $id
            ]
        );
        return reset($result);
    }

    public function getCompanyFromCurrentEmployee(): array
    {
        $auth = new Login();
        $employeeEmail = $auth->getSanitizedEmail();

        $isCompanyEmail = $this->database->has('company', ['email' => $employeeEmail]);
        if (!$isCompanyEmail) {
            $employeeEmail = $this->database->get('company', 'email', ['id' => Company::BWW()->getValue()]);
        }

        $result = $this->database->select(
            'company',
            [
                'company.id',
                'company.name(companyname)',
                'company.email(companyemail)',
                'company.address(companyaddress)',
                'company.website'
            ],
            ['email' => $employeeEmail]
        );

        return reset($result);
    }
}
