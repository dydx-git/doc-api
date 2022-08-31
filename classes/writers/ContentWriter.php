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

    public function Write(string $title = '', string $content = ''): bool
    {
        $auth = new Login();

        if (!$title || !$auth->isUserAdmin()) {
            return false;
        }

        return $this->database->insert(
            "$this->tableName",
            [
                'employeeid' => $auth->getCurrentEmployeeId(),
                'title' => $title,
                'content' => $content
            ]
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
