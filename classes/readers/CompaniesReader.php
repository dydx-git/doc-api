<?php

namespace Readers;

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

        foreach ($companies as $company) {
            $dataById[$company['id']] = $company;
        }

        return $dataById;
    }

    
    public function getCompanyFromOrderId(int $id): int
    {
        $result = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]company' => ['client.companyid' => 'id'],
            ],
            [
                'company.id(id)'
            ],
            [
                'design.id' => $id
            ]
        );
        $result = reset($result);
        return reset($result);
    }
    
    public function getCompanyFromClientId(int $id): int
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
                'design.id' => $id
            ]
        );
        $result = reset($result);
        return reset($result);
    }
}
