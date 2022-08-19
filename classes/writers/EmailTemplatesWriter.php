<?php

namespace Writers;

use auth\Login;

class EmailTemplatesWriter extends Writer
{
    public function Write(string $title = '', string $content = ''): bool
    {
        // $uploadDirectory = __DIR__ . "/../../.attachments"
        $auth = new Login();

        if (!$title || !$auth->isUserAdmin()) return false;

        return $this->database->insert(
            'email_template',
            [
                'title' => $title,
                'content' => $content
            ]
        )->rowCount() !== 0 ? true : false;
    }

    public function Update(int $id, string $title, string $content): bool
    {
        $this->database->update(
            'email_template',
            [
                'title' => $title,
                'content' => $content
            ],
            ['id' => $id]
        );
        return true;
    }
}
