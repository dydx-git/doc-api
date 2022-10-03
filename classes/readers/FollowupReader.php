<?php

namespace Readers;

use DateTime;
use enums\PartsOfDay;

class FollowupReader extends Reader
{
    public function readClient(int $clientId): array
    {
        $scheduledEmailsDetails = $this->database->select(
            'scheduled_email',
            [
                'id',
                'frequency',
                'interval',
                'weekday',
                'part_of_day',
                'clientid',
                'last_emailed',
                'templateid',
                'employeeid',
            ],
            [
                'clientid' => $clientId
            ]
        );

        $followUpData = $this->database->select(
            'follow_up',
            [
                'last_emailed', 'last_called'
            ],
            [
                'id' => $clientId
            ]
        );
        $followUpData['schedulesInfo'] = $scheduledEmailsDetails;

        return $followUpData;
    }

    public function read(): array
    {
        $data = $this->database->select(
            "scheduled_email",
            [
                "[>]follow_up" => ["clientid" => "id"]
            ],
            [
                'frequency',
                'interval',
                'weekday',
                'part_of_day',
                'follow_up.email',
                'clientid',
                'last_emailed',
                'templateid',
                'employeeid',
            ]
        );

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

    private function isEmailingTooEarly(DateTime $lastEmailed): bool
    {
        $now = new DateTime();
        $lastEmailedDiff = $now->diff($lastEmailed);
        $diffHours = $lastEmailedDiff->h;
        $diffHours = $diffHours + ($lastEmailedDiff->days * 24);
        return $diffHours < 23;
    }

    private function calculateNextScheduledTime(array $scheduleParameters, DateTime $lastEmailSentDate): DateTime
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
}
