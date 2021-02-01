<?php

namespace Readers;

class CompaniesReader extends Reader
{
    public function Read(): array
    {
        $companies = $this->database->select('company', [
            'id',
            'name',
            'email',
            'address',
            'website'
        ]);

        foreach ($companies as $company) {
            $dataById[$company['id']] = $company;
        }

        return $dataById;
    }
}
