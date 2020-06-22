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
        // $currentEmployeeId = $authenticator->getCurrentEmployeeId();
        $currentEmployeeId = 1;

        $reader = new LeadsReader();
        $leadsToday = $reader->Read([
            WorkTimeCalculator::getDayStartTime(),
            WorkTimeCalculator::getDayEndTime()
        ]);

        if (count($leadsToday) == 0) {
            return $data = $this->database->insert(
                'content',
                [
                    'content' => $leadsContent,
                    'employeeid' => $currentEmployeeId
                ]
            )->rowCount() !== 0 ? true : false;
        }

        return $this->database->update(
            'content',
            [
                'content' => $leadsContent,
                'employeeid' => $currentEmployeeId,
                'date' => $this->now->format('Y-m-d H:i:s')
            ],
            [
                'id' => reset($leadsToday)['id']
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
