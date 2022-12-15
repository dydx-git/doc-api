<?php

namespace Readers;

use auth\Login;
use Medoo\Medoo;
use Utilities\SmartContentReader;

class ScriptsReader extends Reader
{
    public function read(int $id = null): array
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $authorizedEmployeeIds = [
            $employeeId
        ];
        $authorizedEmployeeIds = array_merge($authorizedEmployeeIds, $auth->getAdminEmployeeIds());

        $whereParameter = [
            'ORDER' => 'id',
            'employeeid' => $authorizedEmployeeIds
        ];

        if ($id == null) {
            return $this->database->select('script', [
                'id',
                'title',
                'content' => Medoo::raw("SUBSTRING(content, 1, 180)"),
                'date'
            ], $whereParameter);
        }

        $scripts = $this->database->select('script', ['title', 'content', 'date'], ['id' => $id]);
        $script = reset($scripts);

        if ($auth->isUserAdmin()) {
            return $script;
        }

        $smartReader = new SmartContentReader();
        $script['content'] = $smartReader->Read($script['content']);

        return $script;
    }
}
