<?php

namespace Readers;

use Medoo\Medoo;

class EmailTemplatesReader extends Reader
{
    public function Read(int $id = null): array
    {
        $whereParameter = ['ORDER' => 'id'];
        $contentSelect = 'content';
        if ($id)
            $whereParameter['id'] = $id;
        else $contentSelect = "SUBSTRING(content, 1, 180)";

        $result = $this->database->select('email_template', ['id', 'title', 'content' => Medoo::raw($contentSelect)], $whereParameter);
        if ($result && $id) $result = reset($result);

        echo json_encode($result);
        return $result;
    }
}
