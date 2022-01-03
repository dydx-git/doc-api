<?php

namespace Writers;

use auth\Login;
use Medoo\Medoo;

class ScriptsWriter extends Writer
{
    public function Write(string $title = '', string $content = ''): bool
    {
        $auth = new Login();

        if (!$title || !$content) {
            return false;
        }

        return $this->database->insert('script', 
        [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'title' => $title,
            'content' => $content
        ])->rowCount() !== 0 ? true : false;
    }

    public function Update(int $id = null, string $title = '', string $content = ''): bool
    {
        if (!$id || !$title || !$content) {
            return false;
        }

        $auth = new Login();
        if ($auth->get_username() !== 'admin') {
            $whereParameters = [
                'employeeid' => $auth->getCurrentEmployeeId()
            ];
        }
        $whereParameters['id'] = $id;

        return $this->database->update('script',
        [
            'title' => $title,
            'content' => $content
        ], $whereParameters)->rowCount() !== 0 ? true : false;
    }
}
