<?php

namespace Readers;

use enums\Company;

class CompaniesReader extends Reader
{
    public function Read(): array
    {
        $companies = $this->database->select(
            'company',
            [
                'id',
                'name',
                'email',
                'address',
                'website'
            ],
            ['id[!]' => Company::ALIKHAN()->getValue()]
        );

        foreach ($companies as $company) {
            $dataById[$company['id']] = $company;
        }

        return $dataById;
    }
}
