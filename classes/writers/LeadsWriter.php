<?php

namespace Writers;

use auth\Login;
use DateTime;
use utilities\WorkTimeCalculator;
use Readers\LeadsReader;
use TypeError;

class LeadsWriter extends Writer
{
    public function Write(int $pageNum = 1, string $content = null): bool
    {
        $authenticator = new Login();
        try {
            $currentEmployeeId = $authenticator->getCurrentEmployeeId();
        } catch (TypeError $th) {
            return false;
        }
        $now = new DateTime();

        $reader = new LeadsReader();
        $leadsRecent = $reader->Read($pageNum, [
            new DateTime('-2 hours'),
            new DateTime()
        ]);

        if (count($leadsRecent) == 0) {
            return $this->database->insert(
                'content',
                [
                    'content' => $content,
                    'employeeid' => $currentEmployeeId,
                    'page' => $pageNum,
                    'date' => $now->format('Y-m-d H:i:02')
                ]
            )->rowCount() !== 0 ? true : false;
        }

        $leadsRecent = reset($leadsRecent);
        $contentDifference = (strlen($content) - strlen($leadsRecent['content'])) / abs(strlen($leadsRecent['content']));

        if ($contentDifference < -.60) {
            // if more than 60% content is missing from
            // the new submission as compared to the
            // last one then do NOT save.
            return false;
        }

        return $this->database->update(
            'content',
            [
                'content' => $content,
            ],
            [
                'id' => $leadsRecent['id']
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
