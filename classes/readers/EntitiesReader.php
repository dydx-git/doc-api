<?php

namespace Readers;

use enums\Company;

class EntitiesReader extends Reader
{
    public function Read($entity = false, string $label = null): array
    {
        $label = $label ?? 'name';
        $whereParamter = null;
        if ($entity == 'company') {
            $whereParamter = ['id[!]' => Company::ALIKHAN()->getValue()];
        }
        return $this->database->select(
            $entity,
            [
                'id(value)',
                "{$label}(label)",
            ],
            $whereParamter
        );
    }
}
