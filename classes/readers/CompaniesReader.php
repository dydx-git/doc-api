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
}
