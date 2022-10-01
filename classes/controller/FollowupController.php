<?php

namespace Controller;

use DateTime;
use enums\Interval;
use enums\Weekday;
use enums\PartsOfDay;
use Exception;

class FollowupController extends Controller
{
    public function readAction($id = '')
    {
        $data = $this->database->select("scheduled_email", 
        [
            "[>]follow_up" => ["clientid" => "id"]
        ], 
        [
            'frequency',
            'interval',
            'weekday',
            'part_of_day',
            'email',
            'clientid',
            'last_emailed',
            'templateid',
            'employeeid',
        ]);
        
        $now = new DateTime();
        $result = [];
        foreach ($data as $scheduledEmail) {
            $lastEmailed = new DateTime($scheduledEmail['last_emailed']);
            if ($this->isEmailingTooEarly($lastEmailed)) continue;

            $sendTime = $this->calculateNextScheduledTime($scheduledEmail['frequency'], $scheduledEmail['interval'], $scheduledEmail['weekday'], $scheduledEmail['part_of_day'], $lastEmailed);
            $diffDays = $now->diff($sendTime)->days;
            if (abs($diffDays) > 1) continue;

            $result[] = $scheduledEmail;
        }

        return $result;
    }

    private function isEmailingTooEarly(DateTime $lastEmailed) : bool
    {
        $now = new DateTime();
        $lastEmailedDiff = $now->diff($lastEmailed);
        $diffHours = $lastEmailedDiff->h;
        $diffHours = $diffHours + ($lastEmailedDiff->days*24);
        return $diffHours < 23;
    }

    private function calculateNextScheduledTime(array $scheduleParameters, DateTime $lastEmailSentDate) : DateTime
    {
        [$frequency, $interval, $weekday, $partOfDay] = $scheduleParameters;
        $lastEmailSentDate->modify("+$frequency $interval");
        $lastEmailSentDate->modify("next $weekday");
        $lastEmailSentDate->setTime($this->getHours($partOfDay), 0, 0);

        return $lastEmailSentDate;
    }

    private function getHours(string $partOfDay) 
    {
        $hour = 9;
        switch ($partOfDay) {
            case PartsOfDay::MORNING()->getValue():
                $hour = 10;
                break;
            
            case PartsOfDay::AFTERNOON()->getValue():
                $hour = 14;
                break;
            
            case PartsOfDay::EVENING()->getValue():
                $hour = 17;
                break;
        }
        return $hour;
    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post)
            return $this->ThrowErrorResponse();

        $result = $this->GetParsedEnums($post);
        if (!$result)
            return $this->ThrowErrorResponse();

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

    private function ThrowErrorResponse() : bool
    {
        http_response_code(405);
        echo json_encode(false);
        return false;   
    }
}
