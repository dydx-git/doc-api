<?php

namespace Controller;

use Readers\ClientsReader;
use Readers\FollowupReader;
use Writers\FollowupWriter;

class FollowupController extends Controller
{

    public function writeAction()
    {
        $writer = new FollowupWriter();
        if (!$writer->Write()) http_response_code(500);
    }

    public function readAction(int $clientid = null)
    {
        if (!$clientid) {
            http_response_code(405);
            return false;
        }
        $reader = new FollowupReader();
        echo json_encode($reader->ReadByClientId($clientid), true);
    }

    public function readClientContactLogsAction(int $clientid = null)
    {
        if (!$clientid) {
            http_response_code(405);
            return false;
        }
        $data = null;
        echo json_encode($data, true);
    }

    public function writeTrackedClientsContactHistoryAction()
    {
        $trackedClients = $this->database->select('follow_up', ['id', 'email'], ['is_active' => 1]);

        $reader = new FollowupReader();
        $callLogs = $reader->getAllCallLogs();

        $writer = new FollowupWriter();
        $phoneNumbers = ClientsReader::getAllPhoneNumbers();

        foreach ($trackedClients as $client) {
            $writer->InsertClientCallRecord(
                $callLogs,
                $client['id'],
                !is_array($phoneNumbers[$client['id']])
                    ? [$phoneNumbers[$client['id']]]
                    : $phoneNumbers[$client['id']]
            );
            $writer->InsertClientEmailedRecord($client['id'], $client['email']);
        }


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
    