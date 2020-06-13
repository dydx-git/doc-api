<?php

namespace Readers;

use auth\Login;
use Readers\Reader;

class EntitiesReader extends Reader
{
    public function Read($entities = false): array
    {
        return $this->database->select(
            $entities,
            [
                'id(value)',
                'name(label)'
            ]
        );
    }
}
