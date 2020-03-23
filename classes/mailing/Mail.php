<?php

require_once dirname(__FILE__).'/../auth/base32static.php';
use League\OAuth2\Client\Provider\Google;
use PHPMailer\PHPMailer\OAuth;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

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
        $mail->SMTPDebug = SMTP::DEBUG_CLIENT;
        $this->mail->SMTPAuth = true;
        $this->mail->SMTPSecure = 'tls';
        $this->mail->Port = 587;
        $this->mail->Host = 'smtp.gmail.com';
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
                    'userName' => $email,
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
        $email = $client_to_mail['email'];
        if (is_array($email)) {
            foreach ($email as $single_email) {
                $this->mail->addCC($single_email, $client_to_mail['name']);
            }
        } else {
            $this->mail->addAddress($email, $client_to_mail['name']);
        }

        if (!$this->mail->Send()) {
            // echo $this->mail->ErrorInfo;
            return false;
        } else {
            return true;
        }
    }

    public function addBlobAttachment(string $blob, string $file_name)
    {
        $this->mail->addStringAttachment($blob, $file_name);
    }

    public function clearSenderInfo()
    {
        $this->mail->Username = null;
        $this->mail->Password = null;
        $this->mail->clearAddresses();
        $this->mail->clearReplyTos();
        $this->mail->ClearAllRecipients();
    }
}
