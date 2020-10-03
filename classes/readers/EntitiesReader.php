<?php

namespace Readers;

class EntitiesReader extends Reader
{
    public function Read($entity = false, string $label = null): array
    {
        $label = $label ?? 'name';

        return $this->database->select(
            $entity,
            [
                'id(value)',
                "{$label}(label)",
            ]
        );
    }
}
