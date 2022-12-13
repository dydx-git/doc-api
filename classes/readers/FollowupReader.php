<?php

namespace Readers;

use CSVToArray;
use DateTime;
use enums\PartsOfDay;
use Medoo\Medoo;

class FollowupReader extends Reader
{
    public function ReadClientSchedules(int $clientId): array
    {
        $scheduledEmailsDetails = $this->database->select(
            'scheduled_email',
            [
                'id',
                'frequency',
                'time_interval',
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

    public function ReadClients(): array
    {
        $whereParameters = ClientsReader::GetWhereParameters();
        unset($whereParameters['ORDER']['clientid']);
        $whereParameters['ORDER']['is_active'] = "DESC";
        return $this->database->select(
            'client',
            [
                "[>]follow_up" => ["client.id" => "id"]
            ],
            [
                'client.id',
                'client.name',
                'is_active' => Medoo::raw('COALESCE(is_active, 0)')
            ],
            $whereParameters
        );
    }

    public function getAllCallLogs(): array
    {
        $reader = new FilesReader(__DIR__ . "/../../.calls");
        $callFilesPath = $reader->ReadAllFilesInDirectory("csv");
        $relevantFiles = $this->getSingleCallLogFileForEachMonth($callFilesPath);

        $converter = new CSVToArray(";");
        $allCalls = [];

        foreach ($relevantFiles as $filePath) {
            $converter->setFile($filePath);
            $converter->parse();
            $allCalls = array_merge($converter->getArray(), $allCalls);
        }

        return $allCalls;
    }

    private function getSingleCallLogFileForEachMonth($files): array
    {
        $result = [];
        sort($files); // sorting to try to get the final call file if present
        foreach ($files as $file) {
            $details = pathinfo($file);
            $fileName = str_replace("-final", '', $details['filename']);
            $path = $details['dirname'] . DIRECTORY_SEPARATOR . $fileName;
            if (!array_key_exists($path, $result)) {
                $result[$path] = $file;
            }
        }

        return array_values($result);
    }

    public function ReadByClientId(int $clientid): array|false
    {
        return $this->database->select(
            'scheduled_email',
            [
                '[>]email_template' => ['templateid' => 'id'],
            ],
            [
                'scheduled_email.id',
                'frequency',
                'time_interval',
                'weekday',
                'part_of_day',
                'templateid',
                'title',
            ],
            [
                'clientid' => $clientid
            ]
        );
    }

    public function read(): array
    {
        $data = $this->database->select(
            "scheduled_email",
            [
                "[>]follow_up" => ["clientid" => "id"]
            ],
            [
                'scheduled_email.frequency',
                'time_interval',
                'weekday',
                'part_of_day',
                'scheduled_email.email',
                'clientid',
                'last_emailed',
                'templateid(templateId)',
                'employeeid',
            ],
            [
                'is_active' => 1
            ]
        );

        $now = new DateTime();
        $result = [];
        foreach ($data as $scheduledEmail) {
            $lastEmailed = new DateTime($scheduledEmail['last_emailed']);
            if ($this->isEmailingTooEarly($lastEmailed)) {
                continue;
            }

            $sendTime = $this->calculateNextScheduledTime($scheduledEmail['frequency'], $scheduledEmail['time_interval'], $scheduledEmail['weekday'], $scheduledEmail['part_of_day'], $lastEmailed);
            $diffDays = $now->diff($sendTime)->days;
            if (abs($diffDays) > 1) {
                continue;
            }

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

    private function getHours(string $partOfDay): int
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
