<?php

require_once dirname(__FILE__) . '/auth/base32static.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\OAuth;
use League\OAuth2\Client\Provider\Google;

class Mail
{
    protected $mail;

    public function __construct(PHPMailer $mail)
    {
        $this->mail = $mail;
        $this->clientId = '577153395095-m11kqjmpeeldg984qu9191d3eu1asdcb.apps.googleusercontent.com';

        $this->mail->IsSMTP();
        // SMTP::DEBUG_OFF = off (for production use)
        // SMTP::DEBUG_CLIENT = client messages
        // SMTP::DEBUG_SERVER = client and server messages
        $mail->SMTPDebug = SMTP::DEBUG_SERVER;
        $this->mail->SMTPAuth = true;
        $this->mail->SMTPSecure = "tls";
        $this->mail->Port = 587;
        $this->mail->Host = "smtp.gmail.com";
        $this->mail->SMTPAuth = true;
        $this->mail->AuthType = 'XOAUTH2';
        $this->mail->WordWrap = 80;
        $this->mail->Timeout = 10000;
        $this->mail->CharSet = PHPMailer::CHARSET_UTF8;
        $this->mail->IsHTML(true);
    }

    public function initializeAuthentication(string $clientSecret, string $refreshToken, string $email, string $alias)
    {
        $provider = new Google(
            [
                'clientId' => $this->clientId,
                'clientSecret' => $clientSecret,
            ]
        );

        $this->mail->setOAuth(
            new OAuth(
                [
                    'provider' => $provider,
                    'clientId' => $this->clientId,
                    'clientSecret' => $clientSecret,
                    'refreshToken' => $refreshToken,
                    'userName' => $email
                ]
            )
        );
        $this->mailFrom($email, $alias);
    }

    public function setContent(string $subject, string $content)
    {
        $this->mail->Subject = $subject;
        $this->mail->MsgHTML($content);
    }

    public function mailFrom(string $username, string $alias)
    {
        $this->mail->addReplyTo($username, $alias);
        $this->mail->setFrom($username, $alias);
    }

    public function mailTo(array $client_to_mail)
    {
        $this->mail->addAddress($client_to_mail['email'], $client_to_mail['name']);

        if (!$this->mail->Send()) {
            echo $this->mail->ErrorInfo;
        }

    }

    public function clearSenderInfo()
    {
        $this->mail->Username = null;
        $this->mail->Password = null;
        $this->mail->clearAddresses();
        $this->mail->clearReplyTos();
        $this->mail->ClearAllRecipients();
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

    private function getClientEmails(array $follow_up_clients, array $clients)
    {
        $follow_up_emails = array_column($follow_up_clients, 'email', 'id');
        
        $null_emails_follow_ups = array_keys($follow_up_emails, null, true);
        
        if (!empty($null_emails_follow_ups)) {
            return $this->getRelevantMails($null_emails_follow_ups, $clients);
        } else {
            return null;
        }

    }

    public function updateClientEmails(DatabaseTable $emailsTable, array $follow_up_clients, array $clients)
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

        $clients_to_mail = array_intersect_key($client_by_ids, $client_ids_to_mail);

        return $clients_to_mail;
    }

    public function updateFrequency(DatabaseTable $emailsTable, array $new_frequencies)
    {
        $emailsTable->update([
            'id' => $new_frequencies['id'],
            'frequency' => $new_frequencies['frequency']]);
    }

    public function getClientsToMailToday(array $clients_to_mail)
    {
        $now = new DateTime();

        foreach ($clients_to_mail as $key => $value) {
            if (!is_null($value['last_emailed'])) {
                $last_emailed = new DateTime($value['last_emailed']);
                $weeks_passed = round($last_emailed->diff($now)->days / 7);

                if ($weeks_passed == $value['frequency'] && $value['frequency'] != 0) {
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

    public function removeInactiveMails(DatabaseTable $emailsTable, array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $inactive_mails = array_diff_key($follow_ups, $clients_to_mail);

        foreach ($inactive_mails as $key => $value) {
            $emailsTable->delete($key);
        }
    }

    public function updateLastEmailed(DatabaseTable $emailsTable, array $mailed_clients)
    {
        $now = new DateTime();

        foreach ($mailed_clients as $key => $value) {
            $emailsTable->update([
                'id' => $key,
                'last_emailed' => $now,
            ]);
        }
    }

    public function insertNewMailingEntries(DatabaseTable $emailsTable, array $follow_ups, array $clients_to_mail)
    {
        $follow_ups = array_column($follow_ups, 'email', 'id');
        $new_follow_ups = array_diff_key($clients_to_mail, $follow_ups);

        if (!empty($new_follow_ups)) {
            foreach ($new_follow_ups as $key => $value) {
                $emailsTable->insert([
                    'id' => $key,
                    'email' => null,
                    'last_emailed' => null]);
            }
        }
    }

}
