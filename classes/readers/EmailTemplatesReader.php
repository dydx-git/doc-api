<?php

namespace Readers;

use Medoo\Medoo;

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

        if ($result && $id) {
            $result = reset($result);
            $result['childrenTemplateIds'] = $this->getChildEmailTemplateIds($id);
            
            $attachmentsReader = new AttachmentsReader();
            $attachmentsReader->uploadDirectory = __DIR__ . "/../../.emails";
            $result['attachedFileNames'] = array_column($attachmentsReader->Read($id, [], false), 'name');
        }

        echo json_encode($result, JSON_NUMERIC_CHECK);
        return $result;
    }

    private function getChildEmailTemplateIds(int $parentId)
    {
        return $this->database->select('email_template', 'id', ['parent_id' => $parentId, 'ORDER' => 'rank']);
    }

    private function getSingleRecordSelectParams()
    {
        $columnSelect = $this->getDefaultColumnsSelect();
        array_push($columnSelect, 'parent_id', 'rank', 'content');

        return $columnSelect;
    }

    private function getRecordsListSelectParams()
    {
        $columnSelect = $this->getDefaultColumnsSelect();
        $columnSelect['content'] = Medoo::raw('SUBSTRING(content, 1, 180)');

        return $columnSelect;
    }

    private function getDefaultColumnsSelect()
    {
        return ['id', 'title'];
    }
}
