<?php

namespace Readers;

use auth\Login;
use Utilities\SmartContentReader;

class EmailTemplatesReader extends Reader
{
    public function Read(int $id = null): array
    {
        $whereParameter = ['ORDER' => 'id'];

        if ($id) {
            $whereParameter['id'] = $id;
            $columnSelect = $this->getSingleRecordSelectParams();
        } else {
            $whereParameter['parent_id'] = null;
            $columnSelect = $this->getRecordsListSelectParams();
        }

        $result = $this->database->select('email_template', $columnSelect, $whereParameter);

        $smartReader = new SmartContentReader();
        if (!$result) {
            return $result;
        }

        if ($id) {
            $result = reset($result);
            $result['childrenTemplateIds'] = $this->getChildEmailTemplateIds($id);
            $auth = new Login();
            $smartReader->id = $id;
            if (!$auth->isUserAdmin()) {
                $result['content'] = $smartReader->Read($result['content']);
            }

            $attachmentsReader = new AttachmentsReader();
            $attachmentsReader->uploadDirectory = __DIR__ . "/../../.emails";
            $result['attachedFileNames'] = array_column($attachmentsReader->Read($id), 'name');
        } else {
            $parsedResult = [];
            foreach ($result as $record) {
                $parsedResult[] = $this->parseRecord($record);
            }

            $result = $parsedResult;
        }

        return $result;
    }

    private function parseRecord(array $record): array
    {
        $smartReader = new SmartContentReader();
        $id = $record['id'];
        $smartReader->id = $id;
        $parsed = $smartReader->Parse($record['content']);
        $record['content'] = substr($parsed->content, 0, 100);
        $record['variables'] = $parsed->variables;

        $childTemplateIds = $this->getChildEmailTemplateIds($id);
        foreach ($childTemplateIds as $childId) {
            $smartReader->id = $childId;
            $content = $this->database->get('email_template', 'content', ['id' => $childId]);
            $parsedChild = $smartReader->Parse($smartReader->Read($content));
            $record['variables'] = array_merge($record['variables'], $parsedChild->variables);
        }

        return $record;
    }

    private function getChildEmailTemplateIds(int $parentId): array
    {
        $data = $this->database->select('email_template', 'id', ['parent_id' => $parentId, 'ORDER' => 'rank']);
        if (!$data) {
            return [];
        }
        return $data;
    }

    private function getSingleRecordSelectParams()
    {
        $columnSelect = $this->getDefaultColumnsSelect();
        array_push($columnSelect, 'parent_id', 'rank', 'content');

        return $columnSelect;
    }

    private function getRecordsListSelectParams()
    {
        return $this->getDefaultColumnsSelect();
    }

    private function getDefaultColumnsSelect()
    {
        return ['id', 'title', 'content'];
    }
}
