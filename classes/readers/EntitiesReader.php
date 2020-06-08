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
                    'id',
                    'name'
                ]
            );
        }
        foreach ($entities as $entity) {
            $entityResult = $this->database->select(
                $entity,
                [
                    'id',
                    'name'
                ]
            );
            $result[$entity] = $entityResult;
        }

        return $result;
    }
}