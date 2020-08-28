<?php

namespace Readers;

class EntitiesReader extends Reader
{
    public function Read($entities = false, string $label = null): array
    {
        $label = $label ?? 'name';

        return $this->database->select(
            $entities,
            [
                'id(value)',
                "{$label}(label)",
            ]
        );
    }
}
