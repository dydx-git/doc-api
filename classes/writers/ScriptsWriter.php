<?php

namespace Writers;

use auth\Login;
use Medoo\Medoo;

class ScriptsWriter extends Writer
{
    public function Write(string $title = '', string $content = ''): bool
    {
        $auth = new Login();

        if (!$title || $auth->get_username() !== 'admin') {
            return false;
        }

        return $this->database->insert(
            'script',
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
            'script',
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
            'script',
            $whereParameters
        )->rowCount() !== 0 ? true : false;
    }
}
