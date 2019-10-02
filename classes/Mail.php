<?php

require_once dirname(__FILE__) . '/auth/base32static.php';
use PHPMailer\PHPMailer\PHPMailer;

class Mail
{
    protected $mail;

    public function __construct(PHPMailer $mail)
    {
        $this->mail = $mail;

        $this->mail->IsSMTP();
        $this->mail->SMTPDebug = 3;
        $this->mail->SMTPAuth = true;
        $this->mail->SMTPSecure = "tls";
        $this->mail->Port = 587;
        $this->mail->Host = "smtp.gmail.com";
        $this->mail->Mailer = "smtp";
        $this->mail->WordWrap = 80;
        $this->mail->Timeout = 10000;
        $this->mail->IsHTML(true);
    }

    public function setContent(string $subject, string $content)
    {
        $this->mail->Subject = $subject;
        $this->mail->MsgHTML($content);
    }

    public function mailFrom(string $username, string $password)
    {
        $this->mail->Username = $username;
        $this->mail->Password = $password;
        $this->mail->SetFrom($username, $username);
        $this->mail->AddReplyTo($username, $username);
    }

    public function mailTo(array $client_to_mail)
    {
        $this->mail->addAddress($client_to_mail['email'] . '.com', $client_to_mail['name']);

        // if (!$this->mail->Send()) {
        //     echo $this->mail->ErrorInfo;
        // } else {
        //     echo "Mail sent";
        // }
    }

    public function clearSenderInfo()
    {
        $this->mail->Username = null;
        $this->mail->Password = null;
        $this->mail->clearAddresses();
        $this->mail->clearReplyTos();
        $this->mail->ClearAllRecipients();
    }

    public function filterByFrequency(array $clients_to_mail, array $follow_up_mails)
    {
        throw new Exception("Error Processing Request", 1);
    }

    public function getClientsToMail(array $follow_up_clients, array $clients, array $avg_jobs_per_client, array $jobs_per_client)
    {
        $clients_leaving = array_diff_key($avg_jobs_per_client, $jobs_per_client);
        $clients_staying = array_intersect_key($jobs_per_client, $avg_jobs_per_client);

        foreach ($clients_staying as $key => $value) {
            $difference[$key] = $avg_jobs_per_client[$key] - $value;
            $slower_now[$key] = $difference[$key];
        }

        $client_ids_to_mail = array_replace($slower_now, $clients_leaving);

        foreach ($clients as $key => $value) {
            $client_by_ids[$value['id']]['name'] = $value['name'];
            $client_by_ids[$value['id']]['companyid'] = $value['companyid'];
        }

        foreach ($follow_up_clients as $key => $value) {
            $client_by_ids[$value['id']]['email'] = $value['email'];
            $client_by_ids[$value['id']]['frequency'] = $value['frequency'];
            $client_by_ids[$value['id']]['last_emailed'] = $value['last_emailed'];
        }

        $clients_to_mail = array_intersect_key($client_by_ids, $client_ids_to_mail);

        return $clients_to_mail;
    }

    public function sortClientsByCompanyId(array $clients_to_mail)
    {
        foreach ($clients_to_mail as $key => $value) {
            $sorted_clients[$value['companyid']][$key] = $value;
        }

        return $sorted_clients;
    }

    public function updateFrequency(DatabaseTable $emailsTable, array $new_frequencies)
    {
        $emailsTable->update([
            'id' => $new_frequencies['id'],
            'frequency' => $new_frequencies['frequency']]);
    }

    // subtracting current week from last_emailed and compare the result with their respective frequency
    public function getClientsToMailToday(array $clients_to_mail)
    {
        $now = new DateTime();

        foreach ($clients_to_mail as $client) {
            $last_emailed = new DateTime($client['last_emailed']) ;
            $weeks_passed = $last_emailed->diff($now)->days/7;

            if ($weeks_passed == $client['frequency'] && $weeks_passed != 0) {
                $clients_to_mail_today[] = $client;
            } elseif ($weeks_passed > 4) {
                $clients_to_mail_today[] = $client;
            }
        }

        return $clients_to_mail_today;
    }

    public function updateLastEmailed(DatabaseTable $emailsTable, array $mailed_clients)
    {
        $now = new DateTime();

        foreach ($mailed_clients as $key => $value) {
            $emailsTable->update([
                'id' => $key,
                'last_emailed' => $now
            ]);
        }
    }

    public function getMissingFrequencyEntries(array $follow_ups)
    {
        foreach ($follow_ups as $follow_up) {
            if ($follow_up['frequency'] == 0) {
                $missing_freqs[] = $follow_up;
            }
        }

        return $missing_freqs;
    }

    public function insertNewMailingEntries(DatabaseTable $emailsTable, array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $new_follow_ups = array_diff_key($clients_to_mail, $follow_ups);

        if (!empty($new_follow_ups)) {
            foreach ($new_follow_ups as $key => $value) {
                $emailsTable->insert([
                    'id' => $key,
                    'email' => $value['email']]);
            }
        }
    }

}
