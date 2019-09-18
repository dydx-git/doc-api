<?php

require_once dirname(__FILE__) . '/auth/base32static.php';
use PHPMailer\PHPMailer\PHPMailer;

class Mail
{
    protected $pdo;
    protected $table;
    protected $primaryKey;

    public function __construct(PHPMailer $mail, string $subject, string $content)
    {
        $this->mail = $mail;
        $this->subject = $subject;
        $this->content = $content;

        $mail->IsSMTP();
        $mail->SMTPDebug = 2;
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = "tls";
        $mail->Port = 587;
        $mail->Host = "smtp.gmail.com";
        $mail->Mailer = "smtp";
        $mail->Subject = $this->subject;
        $mail->MsgHTML($this->content);
        $mail->WordWrap = 80;
        $mail->IsHTML(true);
    }

    public function mailTo(string $alias, string $username, string $password, string $sendto)
    {
        $this->mail->Username = $username;
        $this->mail->Password = $password;
        $this->mail->SetFrom($username, $alias);
        $this->mail->AddReplyTo($username, $alias);
        $this->mail->AddAddress($sendto);
    }

    public function filterByFrequency(array $clients_to_mail, array $follow_up_mails)
    {
        throw new Exception("Error Processing Request", 1);
    }

    public function updateFrequency(DatabaseTable $emailsTable, array $new_frequencies)
    {
        if (!array_key_exists(1, $new_frequencies)) {
            $emailsTable->update([
                'id' => $new_frequencies['id'],
                'frequency' => $new_frequencies['frequency']]);
        } else {
            foreach ($new_frequencies as $new_frequency) {
                $emailsTable->update([
                    'id' => $new_frequency['id'],
                    'frequency' => $new_frequency['frequency']]);
            }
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
