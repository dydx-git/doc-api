<?php

namespace Writers;

use auth\Login;
use utilities\WorkTimeCalculator;
use Readers\LeadsReader;

class LeadsWriter
{
    public function Write(string $content = ''): bool
    {
        $leadsContent = $content ?? $_POST['content'];

        $authenticator = new Login();
        // $currentEmployeeId = $authenticator->getCurrentEmployeeId();
        $currentEmployeeId = 1;

        $reader = new LeadsReader();
        $leadsToday = $reader->Read([
            WorkTimeCalculator::getDayStartTime(),
            WorkTimeCalculator::getDayEndTime()
        ]);

        if (count($leadsToday) == 0) {
            $this->database->insert(
                'leads',
                [
                    'content' => urlencode($leadsContent),
                    'employeeid' => $currentEmployeeId
                ]
            );

            return true;
        }

        return $this->database->update(
            'leads',
            [
                'content' => $leadsContent,
                'employeeid' => $currentEmployeeId,
            ],
            [
                'id' => $leadsToday['id']
            ]
        );
    }
}
