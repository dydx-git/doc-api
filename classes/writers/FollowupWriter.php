<?php

namespace Writers;

use auth\Login;
use DateTime;
use enums\Company;
use enums\Interval;
use enums\PartsOfDay;
use enums\Weekday;
use Exception;
use GmailAuthenticator;
use GuzzleHttp\Exception\ConnectException;
use PDOException;
use Readers\ClientsReader;
use Readers\CompaniesReader;

class FollowupWriter extends Writer
{
    private int $retries = 0;

    public function Write(): bool
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post) {
            return false;
        }

        $result = $this->GetParsedEnums($post);
        if (!$result) {
            return false;
        }

        [$interval, $weekday, $partOfDay] = $result;

        $authenticator = new Login();

        $this->database->insert('scheduled_email', [
            'frequency' => $post['frequency'],
            'time_interval' => $interval->getValue(),
            'weekday' => $weekday->getValue(),
            'part_of_day' => $partOfDay->getValue(),
            'email' => $post['email'],
            'clientid' => $post['clientid'],
            'templateid' => $post['templateid'],
            'employeeid' => $authenticator->getCurrentEmployeeId()
        ]);
        // insert client if not exists else mark it active
        try {
            $this->database->insert('follow_up', [
                'id' => $post['clientid'],
                'email' => $post['email'],
                'is_active' => 1
            ]);
        } catch (PDOException $th) {
            $this->database->update(
                'follow_up',
                [
                    'is_active' => 1,
                    'email' => Medoo::raw('COALESCE(email, :email)', [':email' => $post['email']])
                ],
                ['id' => $post['clientid']]
            );
        }

        return true;
    }

    public function RemoveClient(int $clientid)
    {
        $this->database->update(
            'follow_up',
            [
                'is_active' => 0
            ],
            ['id' => $clientid]
        );
    }

    public function AddClient(int $clientid)
    {
        try {
            $this->database->insert('follow_up', [
                'id' => $clientid,
                'email' => null,
                'is_active' => 1
            ]);
        } catch (PDOException $th) {
            $this->database->update(
                'follow_up',
                [
                    'is_active' => 1
                ],
                ['id' => $clientid]
            );
        }
    }

    public function RemoveScheduledEmail(int $id)
    {
        $this->database->delete('scheduled_email', ['id' => $id]);
    }

    public function InsertClientCallRecord(array $callLogs, int $clientid, array $phoneNumber = null): bool
    {
        $phoneNumber ??= ClientsReader::getAllPhoneNumbers()[$clientid];

        foreach ($callLogs as $call) {
            if (!$call['Date'] || !$call['Item'] || !$call['Duration']) {
                continue;
            }

            foreach ($phoneNumber as $number) {
                $numberFromCallLog = ClientsReader::formatPhoneNumber(str_replace('"', '', $call["Item"]));
                if ($number != $numberFromCallLog) {
                    continue;
                }
                $callDate = new DateTime(str_replace("\"", "", $call['Date']));
                try {
                    $this->database->insert(
                        'call_log',
                        [
                            'clientid' => $clientid,
                            'datetime' => $callDate->format('Y-m-d H:i'),
                            'duration' => $call['Duration']
                        ]
                    );
                } catch (PDOException $th) {
                    continue;
                }
            }
        }

        return true;
    }

    public function InsertClientEmailedRecord(int $clientid, string $email): bool
    {
        $companyId = (new CompaniesReader())->getCompanyFromClientId($clientid)['id'];
        $company = new Company((int)$companyId);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        $lastActualEmailed = [];
        try {
            $lastActualEmailed = $gmail->getClientLastEmailedDetails($email, 3);
        } catch (ConnectException $e) {
            if ($this->retries < 3) {
                $this->retries++;
                $this->InsertClientEmailedRecord($clientid, $email);
            } else {
                error_log("Could not connect to Gmail API while getting last emailed info");
                return false;
            }
        }

        foreach ($lastActualEmailed as $msg) {
            try {
                if (!$msg || !$msg['subject'])
                    continue;
                $this->database->insert(
                    'email_log',
                    [
                        'clientid' => $clientid,
                        'datetime' => (new DateTime($msg['date']))->format('Y-m-d H:i'),
                        'subject' => $msg['subject']
                    ]
                );
            } catch (PDOException $th) {
                continue;
            }
        }

        return true;
    }


    private function GetParsedEnums(array $post): array|false
    {
        if (!$post['interval'] || !$post['partOfDay']) {
            return false;
        }

        try {
            $interval = new Interval($post['interval']);
            $weekday = $post['weekday'] ? new Weekday($post['weekday']) : null;
            $partOfDay = new PartsOfDay($post['partOfDay']);
        } catch (Exception) {
            return false;
        }

        return [$interval, $weekday, $partOfDay];
    }
}
