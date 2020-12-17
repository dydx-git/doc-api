<?php

namespace Writers;

use auth\Login;
use utilities\WorkTimeCalculator;
use Readers\LeadsReader;

class LeadsWriter extends Writer
{
    public function Write(string $content = null): bool
    {
        $leadsContent = $content ?? $_POST['content'];

        $authenticator = new Login();
        $currentEmployeeId = $authenticator->getCurrentEmployeeId();

        $reader = new LeadsReader();
        $leadsToday = $reader->Read([
            WorkTimeCalculator::getDayStartTime(),
            WorkTimeCalculator::getDayEndTime()
        ]);

        if (count($leadsToday) == 0) {
            return $this->database->insert(
                'content',
                [
                    'content' => $leadsContent,
                    'employeeid' => $currentEmployeeId
                ]
            )->rowCount() !== 0 ? true : false;
        }

        $leadsToday = reset($leadsToday);
        $contentDifference = (strlen($leadsContent) - strlen($leadsToday['content'])) / abs(strlen($leadsToday['content']));

        if ($contentDifference < -.60) {
            // if more than 60% content is missing from
            // the new submission as compared to the
            // last one then do NOT save.
            return false;
        }

        return $this->database->update(
            'content',
            [
                'content' => $leadsContent,
                'employeeid' => $currentEmployeeId
            ],
            [
                'id' => $leadsToday['id']
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
