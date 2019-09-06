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

    public function mailto(string $alias, string $username, string $password, string $sendto)
    {
        $this->mail->Username = $username;
        $this->mail->Password = $password;
        $this->mail->SetFrom($username, $alias);
        $this->mail->AddReplyTo($username, $alias);
        $this->mail->AddAddress($sendto);
    }

    public function filter_by_frequency(array $clients_to_mail, array $follow_up_mails)
    {
        throw new Exception("Error Processing Request", 1);
    }

    public function save_config(array $clients_mailed)
    {
        // $this->update_frequency(array $clients_mailed);
        throw new Exception("Error Processing Request", 1);
    }

}
