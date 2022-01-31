<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;

class ScriptsReader extends Reader
{
    public function Read(int $id = null): array
    {
        if ($id == null) {
            return $this->database->select('script', [
                'id',
                'title',
                'content' => Medoo::raw("SUBSTRING(content, 1, 180)"),
                'date'
            ]);
        }

        $result = $this->database->select('script', ['title', 'content', 'date'], ['id' => $id]);
        return reset($result);
    }
}
