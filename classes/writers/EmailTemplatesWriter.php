<?php

namespace Writers;

use auth\Login;

class EmailTemplatesWriter extends ContentWriter
{
    public function __construct()
    {
        parent::__construct("email_template");
    }

    public function Write(string $title = '', string $content = '', int $parentId = null): bool
    {
        $auth = new Login();

        if (!$title) {
            return false;
        }
        $insertData = [
            'employeeid' => $auth->getCurrentEmployeeId(),
            'title' => $title,
            'content' => $content,
            'rank' => $this->getRank($parentId)
        ];
        if (!is_null($parentId)) {
            $insertData['parent_id'] = $parentId;
        }

        return $this->database->insert(
                "$this->tableName",
                $insertData
            )->rowCount() !== 0;
    }

    private function getRank(?int $parentId): int
    {
        if (!$parentId) {
            return 1;
        }
        $maxRank = $this->database->max('email_template', 'rank', ['parent_id' => $parentId]);
        if (!$maxRank) {
            return 1;
        }
        return $maxRank + 1;
    }
}
