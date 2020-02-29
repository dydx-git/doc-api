<?php

use PHPMailer\PHPMailer\PHPMailer;

class Login
{
    protected $pdo;
    protected $auth;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->auth = new \Delight\Auth\Auth($this->pdo);
    }
    
    public function authenticate(string $username, string $password)
    {
        try {
            $this->auth->loginWithUsername($username, $password);

            return 'User is logged in';
        }
        catch (\Delight\Auth\UnknownUsernameException $e) {
            return 'Wrong username';
        }
        catch (\Delight\Auth\AmbiguousUsernameException $e) {
            return 'Wrong username';
        }
        catch (\Delight\Auth\InvalidPasswordException $e) {
            return 'Wrong password';
        }
        catch (\Delight\Auth\TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    public function register($email, $password, $username)
    {
        try {
            $userId = $this->auth->registerWithUniqueUsername($email, $password, $username, null);

            echo 'We have signed up a new user with the ID ' . $userId;
        }
        catch (\Delight\Auth\InvalidEmailException $e) {
            return 'Invalid email address';
        }
        catch (\Delight\Auth\InvalidPasswordException $e) {
            return 'Invalid password';
        }
        catch (\Delight\Auth\DuplicateUsernameException $e) {
            return 'Duplicate Username';
        }
        catch (\Delight\Auth\UserAlreadyExistsException $e) {
            return 'User already exists';
        }
        catch (\Delight\Auth\TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    private function pass_reset_email($selector, $token)
    {
        $mail = new PHPMailer();
        $mailer = new Mail($mail);
        $email = $this->auth->getEmail();
        $url = 'https://www.threadtapes.com/doc/reset_password?selector=' . \urlencode($selector) . '&token=' . \urlencode($token);
        $mailer->setContent('Password Reset Request', "Hello, you requested a password change event recently on DISIGN-DOC for " . $this->auth->getUsername() . ". Click <a href='" . $url . "'>here</a> to reset");
        $mailer->mailFrom('admin', 'DISIGN-DOC');
        var_dump($email);
        $mailer->mailTo([["name" => "admin", "email" => $email]]);
    }

    public function isUserLoggedIn()
    {
        return $this->auth->isLoggedIn();
    }

    public function test_stuff()
    {
        return $this->auth->isLoggedIn();
    }

    public function forgot_password()
    {   
        try {
            $email = $this->auth->getEmail();
            $this->auth->forgotPassword($email, function ($selector, $token) {
                $this->pass_reset_email($selector, $token);
            });

            echo 'Request has been generated';
        }
        catch (\Delight\Auth\InvalidEmailException $e) {
            return 'Invalid email address';
        }
        catch (\Delight\Auth\EmailNotVerifiedException $e) {
            return 'Email not verified';
        }
        catch (\Delight\Auth\ResetDisabledException $e) {
            return 'Password reset is disabled';
        }
        catch (\Delight\Auth\TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    public function resend_forgot_request($email)
    {
        try {
            $this->auth->resendConfirmationForEmail($email, function ($selector, $token) {
                $this->pass_reset_email($selector, $token, $email);
            });
        }
        catch (\Delight\Auth\ConfirmationRequestNotFound $e) {
            die('No earlier request found that could be re-sent');
        }
        catch (\Delight\Auth\TooManyRequestsException $e) {
            die('There have been too many requests -- try again later');
        }
    }

    public function can_reset_password(string $selector, string $token)
    {
//        try {
//            return $this->auth->canResetPasswordOrThrow($selector, $token);
//        }
//        catch (\Delight\Auth\InvalidSelectorTokenPairException $e) {
//            die('Invalid token');
//        }
//        catch (\Delight\Auth\TokenExpiredException $e) {
//            die('Token expired');
//        }
//        catch (\Delight\Auth\ResetDisabledException $e) {
//            die('Password reset is disabled');
//        }
//        catch (\Delight\Auth\TooManyRequestsException $e) {
//            die('Too many requests');
//        }
    }

    public function reset_password(string $selector, string $token, string $password)
    {
        try {
            if ($this->auth->canResetPassword($selector, $token)){
                $this->auth->resetPassword($selector, $token, $password);
                echo 'Password has been changed';
            }
        }
        catch (\Delight\Auth\NotLoggedInException $e) {
            die('Not logged in');
        }
        catch (\Delight\Auth\InvalidPasswordException $e) {
            die('Invalid password(s)');
        }
        catch (\Delight\Auth\TooManyRequestsException $e) {
            die('Too many requests');
        }
    }

    public function logout()
    {
        try {
            $auth->logOutEverywhere();
        }
        catch (\Delight\Auth\NotLoggedInException $e) {
            die('Not logged in');
        }
    }

    public function get_url_selector_token(string $url)
    {
        $url_components = parse_url($url); 
        parse_str($url_components['query'], $params);
        return $params;
    }
}
