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
        if (!$writer->Write()) {
            http_response_code(500);
        }
    }

    public function readAction(int $clientid = null): array|bool
    {
        $reader = new FollowupReader();
        if (!$clientid) {
            $data = $reader->Read();
        } else {
            $data = $reader->ReadByClientId($clientid);
        }
        echo json_encode($data, true);
        return $data;
    }

    public function readClientsAction()
    {
        $reader = new FollowupReader();
        echo json_encode($reader->ReadClients(), JSON_NUMERIC_CHECK);
    }

    public function writeClientsAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $clients = $post['clients'];

        $writer = new FollowupWriter();
        foreach ($clients as $client) {
            $writer->AddClient((int)$client);
        }
    }

    public function readClientContactLogsAction(int $clientid = null): array|bool
    {
        if (!$clientid) {
            http_response_code(405);
            return false;
        }
        $callLogs = $this->database->select('call_log', ['datetime', 'duration'], ['clientid' => $clientid], ['ORDER' => ['datetime' => 'DESC']]);
        $emailLogs = $this->database->select('email_log', ['datetime', 'subject'], ['clientid' => $clientid], ['ORDER' => ['datetime' => 'DESC']]);

        $data['callLogs'] = $callLogs;
        $data['emailLogs'] = $emailLogs;

        echo json_encode($data, true);
        return $data;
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

    private function ThrowErrorResponse(): bool
    {
        http_response_code(405);
        echo json_encode(false);
        return false;
    }
}
