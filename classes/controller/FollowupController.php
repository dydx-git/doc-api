<?php

namespace Controller;

use DateTime;
use enums\Interval;
use enums\Weekday;
use enums\PartsOfDay;
use Exception;
use Readers\ClientsReader;
use Readers\FollowupReader;
use Writers\FollowupWriter;

class FollowupController extends Controller
{

    public function writeAction(): bool
    {
        $writer = new FollowupWriter();
        return $writer->Write();
    }

    public function readAction(): bool
    {
        return false;
    }

    public function writeTrackedClientsContactHistoryAction()
    {
        $trackedClients = $this->database->select('follow_up', 'id', ['is_active' => 1]);

        $reader = new FollowupReader();
        $callLogs = $reader->getAllCallLogs();

        $writer = new FollowupWriter();
        $phoneNumbers = ClientsReader::getAllPhoneNumbers();

        foreach ($trackedClients as $clientid)
            $writer->insertClientCallRecord(
                $callLogs,
                $clientid,
                !is_array($phoneNumbers[$clientid])
                    ? [$phoneNumbers[$clientid]]
                    : $phoneNumbers[$clientid]
            );

        return true;
    }

    public function sendAction(): bool
    {
        $reader = new FollowupReader();
        $data = $reader->read();
        return true;
    }

    private function ThrowErrorResponse(): bool
    {
        http_response_code(405);
        echo json_encode(false);
        return false;
    }
}
