<?php

use Controller\StatisticsController;
use Medoo\Medoo;

class ReminderMailer
{
    protected Medoo $database;

    public function __construct() {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function getClientsToEmail()
    {
        $statsController = new StatisticsController();

        $clientsLeaving = $statsController->departingClientsAction();
        $slowerNow = $statsController->slowerClientsAction();

        $clientsToSendEmail = array_merge(array_column($clientsLeaving, 'id'), array_column($slowerNow, 'id'));

        return $this->database->select('client', [
            'name',
            'email'
        ], [
            'id' => $clientsToSendEmail
        ]);
    }

    public function addEmailKey(array $follow_up_clients)
    {
        foreach ($follow_up_clients as $key => $value) {
            $follow_up_clients[$key]['id'] = $key;
            if (!array_key_exists('email', $value)) {
                $follow_up_clients[$key]['email'] = null;
                $follow_up_clients[$key]['last_emailed'] = null;
            }
        }

        return $follow_up_clients;
    }

    public function updateClientEmails(array $follow_up_clients, array $clients)
    {
        $follow_up_client_emails = $this->getClientEmails($follow_up_clients, $clients);

        if (!is_null($follow_up_client_emails)) {
            foreach ($follow_up_client_emails as $key => $value) {
                $emailsTable->update([
                    'id' => $key,
                    'email' => $value,
                ]);
            }
        }
    }

    public function getClientsToMail(array $follow_up_clients, array $clients, array $slower_now, array $clients_leaving)
    {
        function udiffCompare($a, $b)
        {
            return $a['id'] - $b['id'];
        }
        $client_ids_to_mail = array_replace($slower_now, $clients_leaving);
        $new_client = array_udiff($follow_up_clients, $clients, 'udiffCompare');

        foreach ($clients as $key => $value) {
            $client_by_ids[$value['id']]['name'] = $value['name'];
            $client_by_ids[$value['id']]['companyid'] = $value['companyid'];
        }

        foreach ($follow_up_clients as $key => $value) {
            $client_by_ids[$value['id']]['email'] = $value['email'];
            $client_by_ids[$value['id']]['frequency'] = $value['frequency'];
            $client_by_ids[$value['id']]['last_emailed'] = $value['last_emailed'];
        }

        return array_intersect_key($client_by_ids, $client_ids_to_mail);
    }

    public function updateFrequency(array $new_frequencies)
    {
        $emailsTable->update([
            'id' => $new_frequencies['id'],
            'frequency' => $new_frequencies['frequency'], ]);
    }

    public function getClientsToMailToday(array $clients_to_mail)
    {
        $now = new DateTime();

        foreach ($clients_to_mail as $key => $value) {
            if (!is_null($value['last_emailed'])) {
                $last_emailed = new DateTime($value['last_emailed']);
                $weeks_passed = round($last_emailed->diff($now)->days / 7);

                if ($weeks_passed == $value['frequency'] && 0 != $value['frequency']) {
                    $clients_to_mail_today[$key] = $value;
                } elseif ($weeks_passed > 4) {
                    $clients_to_mail_today[$key] = $value;
                }
            } else {
                $clients_to_mail_today[$key] = $value;
            }
        }

        return $clients_to_mail_today ?? null;
    }

    public function removeInactiveMails(array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $inactive_mails = array_diff_key($follow_ups, $clients_to_mail);

        foreach ($inactive_mails as $key => $value) {
            $emailsTable->delete($key);
        }
    }

    public function updateLastEmailed(string $mailed_client_key)
    {
        $now = new DateTime();

        $emailsTable->update([
            'id' => $mailed_client_key,
            'last_emailed' => $now,
        ]);
    }

    public function insertNewMailingEntries(array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $new_follow_ups = array_diff_key($clients_to_mail, $follow_ups);

        if (!empty($new_follow_ups)) {
            foreach ($new_follow_ups as $key => $value) {
                $emailsTable->insert([
                    'id' => $key,
                    'email' => null,
                    'last_emailed' => null, ]);
            }
        }
    }

    private function getRelevantMails(array $null_emails, array $clients)
    {
        $client_with_emails = array_column($clients, 'email', 'id');

        foreach ($null_emails as $null_id) {
            $client_email = explode('/', $client_with_emails[$null_id]);
            $follow_up_emails[$null_id] = $client_email[0];
        }

        return $follow_up_emails;
    }

    private function getClientEmails(array $follow_up_clients, array $clients)
    {
        $follow_up_emails = array_column($follow_up_clients, 'email', 'id');

        $null_emails_follow_ups = array_keys($follow_up_emails, null, true);

        if (!empty($null_emails_follow_ups)) {
            return $this->getRelevantMails($null_emails_follow_ups, $clients);
        }

        return null;
    }
}
