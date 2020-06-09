<?php

namespace Readers;

use auth\Login;
use Readers\Reader;

class EntitiesReader extends Reader
{
    public function Read($entities = false): array
    {
        if (!$entities) {
            return false;
        }
        
        if (is_string($entities)) {
            return $this->database->select(
                $entities,
                [
                    'id(value)',
                    'name(label)'
                ]
            );
        }
        foreach ($entities as $entity) {
            $entityResult = $this->database->select(
                $entity,
                [
                    'id(value)',
                    'name(label)'
                ]
            );
            $result[$entity] = $entityResult;
        }

        return $result;
    }
}