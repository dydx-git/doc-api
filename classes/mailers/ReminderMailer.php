<?php

use Controller\StatisticsController;
use enums\Company;
use Medoo\Medoo;
use Readers\ClientsReader;

class ReminderMailer
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    private function getClientsToEmail()
    {
        $statsController = new StatisticsController();

        $clientsLeaving = $statsController->departingClientsAction();
        $slowerNow = $statsController->slowerClientsAction();

        $clientsToMail = array_merge(array_column($clientsLeaving, 'id'), array_column($slowerNow, 'id'));

        return $clientsToMail;
    }

    public function getClientsToEmailToday()
    {
        $clientsToMail = $this->database->select('follow_up', [
            'id',
            'email',
            'frequency',
            'last_emailed'
        ]);

        $now = new DateTime();

        foreach ($clientsToMail as $client) {
            if (is_null($client['last_emailed'])) {
                $clientsToMailToday[$client['id']] = $client;
                continue;
            }

            $lastEmailed = new DateTime($client['last_emailed']);
            $weeksPassed = round($lastEmailed->diff($now)->days / 7);

            if (
                ($weeksPassed == (int)$client['frequency']
                && 0 != (int)$client['frequency'])
                || $weeksPassed > 4) {
                $clientsToMailToday[$client['id']] = $client;
            }
        }

        return $clientsToMailToday ?? null;
    }

    public function removeInactiveMails(array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $inactive_mails = array_diff_key($follow_ups, $clients_to_mail);

        foreach ($inactive_mails as $key => $value) {
            $emailsTable->delete($key);
        }
    }

    public function updateLastEmailed(int $mailedClientKey)
    {
        $now = new DateTime();

        $this->database->update('follow_up', [
            'id' => $mailedClientKey,
            'last_emailed' => $now->format('Y-m-d'),
        ]);
    }

    private function insertNewMailingEntries(array $clientsToMail)
    {
        $followUps = $this->database->select('follow_up', [
            'id'
        ]);

        $newFollowUps = array_diff($clientsToMail, array_column($followUps, 'id'));

        $reader = new ClientsReader();
        $clientEmails = $reader->getAllEmails();

        foreach ($newFollowUps as $value) {
            $clientEmail = $clientEmails[$value];
            $this->database->insert('follow_up', [
                'id' => $value,
                'email' => is_array($clientEmail) ? reset($clientEmail) : $clientEmail,
                'frequency' => 2,
                'last_emailed' => null,
            ]);
        }
    }

    private function getClientGroupedByCompany(array $clients)
    {
        return $this->database->select(
            'client',
            [
                '[>]company' => ['companyid' => 'id'],
                '[>]follow_up' => ['id' => 'id'],
            ],
            [
                'follow_up.email',
                'companyid',
                'name' => Medoo::raw("substring_index(`client`.`name`, ' ', 1)")
            ],
            [
                'client.id' => array_keys($clients)
            ]
        );
    }

    public function send()
    {
        $this->insertNewMailingEntries($this->getClientsToEmail());
        $clientsToMail = $this->getClientGroupedByCompany($this->getClientsToEmailToday());

        foreach ($clientsToMail as $client) {
            $company = new Company((int)$client['companyid']);
            $gmail = new GmailAuthenticator($company);
            $gmail = $gmail->getGmailClient();
        }
    }
}
