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
                'content' => Medoo::raw("SUBSTRING(content, 1, 169)")
            ]);
        }

        $result = $this->database->select('script', ['title', 'content'], ['id' => $id]);
        return reset($result);
    }
}
