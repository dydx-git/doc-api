<?php

namespace Writers;

use enums\Interval;
use enums\PartsOfDay;
use enums\Weekday;
use Exception;

class FollowupWriter extends Writer 
{
    public function Write(): bool 
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post)
            return false;

        $result = $this->GetParsedEnums($post);
        if (!$result)
            return false;

        [$interval, $weekday, $partOfDay] = $result;

        $this->database->insert('scheduled_email', [
            'frequency' => $post['frequency'],
            'interval' => $interval,
            'weekday' => $weekday,
            'part_of_day' => $partOfDay,
            'email' => $post['email'],
            'clientid' => $post['clientid'],
            'templateid' => $post['templateid'],
            'employeeid' => $this->authenticator->getCurrentEmployeeId()
        ]);
        $this->database->insert('follow_up', [
            'id' => $post['clientid'],
            'email' => $post['email']
        ]);

        return true;
    }

    private function GetParsedEnums(array $post) : array|false
    {
        if (!$post['interval'] || !$post['weekday'] || !$post['partOfDay']) return false;

        try {
            $interval = new Interval($post['interval']);
            $weekday = new Weekday($post['weekday']);
            $partOfDay = new PartsOfDay($post['partOfDay']);
        } catch (Exception) {
            return false;
        }

        return [$interval, $weekday, $partOfDay];
    }
}