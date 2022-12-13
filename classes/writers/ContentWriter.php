<?php

namespace Writers;

use auth\Login;

abstract class ContentWriter extends Writer
{
    protected string $tableName;

    protected function __construct(string $tableName)
    {
        parent::__construct();
        $this->tableName = $tableName;
    }

    public function write(string $title = '', string $content = '', int $parentId = null): bool
    {
        $auth = new Login();

        if (!$title) {
            return false;
        }
        $insertData = [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'title' => $title,
            'content' => $content
        ];
        if (!is_null($parentId)) {
            $insertData['parent_id'] = $parentId;
        }

        return $this->database->insert(
            "$this->tableName",
            $insertData
        )->rowCount() !== 0 ? true : false;
    }

    public function update(int $id, string $title, string $content): bool
    {
        if (!$id || !$title || !$content) {
            return false;
        }

        $auth = new Login();

        $whereParameters = [
            'id' => $id
        ];

        if (!$auth->isUserAdmin()) {
            $admins = $auth->getAdminEmployeeIds();
            $whereParameters['employeeid'] = $auth->getCurrentEmployeeId();
            $scriptOwner = $this->database->get($this->tableName, 'employeeid', ['id' => $id]);
            if (in_array($scriptOwner, $admins)) {
                return false;
            }
        }

        $result = $this->database->update(
            "$this->tableName",
            [
                'title' => $title,
                'content' => $content
            ],
            $whereParameters
        );

        return $result->rowCount() > 0;
    }

    public function delete(int $id): bool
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
