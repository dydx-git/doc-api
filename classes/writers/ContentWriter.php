<?php

namespace Writers;

use auth\Login;
use Medoo\Medoo;

abstract class ContentWriter extends Writer
{
    private string $tableName;

    protected function __construct(string $tableName)
    {
        parent::__construct();
        $this->tableName = $tableName;
    }

    public function Write(string $title = '', string $content = '', int $parentId = null): bool
    {
        $auth = new Login();

        if (!$title || !$auth->isUserAdmin()) {
            return false;
        }
        $insertData = [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'title' => $title,
            'content' => $content
        ];
        if (!is_null($parentId)) $insertData['parent_id'] = $parentId;
        
        return $this->database->insert(
            "$this->tableName",
            $insertData  
        )->rowCount() !== 0 ? true : false;
    }

    public function Update(int $id, string $title, string $content): bool
    {
        if (!$id || !$title || !$content) {
            return false;
        }

        $auth = new Login();
        $whereParameters = [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'id' => $id
        ];

        $this->database->update(
            "$this->tableName",
            [
                'title' => $title,
                'content' => $content
            ],
            $whereParameters
        );
        return true;
    }

    public function Delete(int $id): bool
    {
        $auth = new Login();
        $whereParameters = [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'id' => $id
        ];

        return $this->database->delete(
            "$this->tableName",
            $whereParameters
        )->rowCount() !== 0 ? true : false;
    }
}
