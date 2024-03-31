<?php

namespace auth;

use DatabaseConnector;
use DateTime;
use Delight\Auth\AmbiguousUsernameException;
use Delight\Auth\Auth;
use Delight\Auth\ConfirmationRequestNotFound;
use Delight\Auth\DuplicateUsernameException;
use Delight\Auth\EmailNotVerifiedException;
use Delight\Auth\InvalidEmailException;
use Delight\Auth\InvalidPasswordException;
use Delight\Auth\NotLoggedInException;
use Delight\Auth\ResetDisabledException;
use Delight\Auth\Role;
use Delight\Auth\TooManyRequestsException;
use Delight\Auth\UnknownUsernameException;
use Delight\Auth\UserAlreadyExistsException;
use enums\Company;
use GmailAuthenticator;
use Mail;
use MailInitializer;
use Medoo\Medoo;
use PHPMailer\PHPMailer\PHPMailer;

class Login
{
    protected $pdo;
    protected $auth;
    protected $resetRequestEmail;
    private Medoo $database;

    public function __construct()
    {
        $dbConnector = new DatabaseConnector();
        $this->pdo = $dbConnector->getPdo();
        $this->auth = new Auth($this->pdo);
        $this->resetRequestEmail = null;
        $this->username = null;
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function authenticate(string $username, string $password)
    {
        try {
            $this->auth->loginWithUsername($username, $password, 28800);
            return true;
        } catch (UnknownUsernameException $e) {
            return 'Wrong username';
        } catch (AmbiguousUsernameException $e) {
            return 'Wrong username';
        } catch (InvalidPasswordException $e) {
            return 'Wrong password';
        } catch (TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    public function register($email, $password, $username)
    {
        try {
            $userId = $this->auth->registerWithUniqueUsername($email, $password, $username, null);

            echo 'We have signed up a new user with the ID ' . $userId;
        } catch (InvalidEmailException $e) {
            return 'Invalid email address';
        } catch (InvalidPasswordException $e) {
            return 'Invalid password';
        } catch (DuplicateUsernameException $e) {
            return 'Duplicate Username';
        } catch (UserAlreadyExistsException $e) {
            return 'User already exists';
        } catch (TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    public function isUserLoggedIn()
    {
        return $this->auth->isLoggedIn();
    }

    public function getAdminEmployeeIds(): array
    {
        return $this->database->select(
            'users',
            [
                '[><]employee' => ['username' => 'username']
            ],
            'employee.id',
            [
                'users.roles_mask' => Role::ADMIN
            ]
        );
    }

    public function getCurrentEmployeeName(): string|null
    {
        $currentUser = $this->auth->getUsername();

        $result = $this->database->select(
            'employee',
            'name',
            [
                'username' => $currentUser
            ]
        );

        if (count($result) == 1) {
            return $result[0];
        }

        return null;
    }

    public function getCurrentEmployeeId(): int|null
    {
        $currentUser = $this->auth->getUsername();

        $result = $this->database->select(
            'employee',
            'id',
            [
                'username' => $currentUser
            ]
        );

        if (count($result) == 1) {
            return $result[0];
        }

        return null;
    }

    public function getCurrentEmployeeJoiningDate(): DateTime|null
    {
        $currentUser = $this->auth->getUsername();

        return $this->getJoiningDate($currentUser);
    }

    private function getJoiningDate(string $username): DateTime|null
    {
        $result = $this->database->select(
            'users',
            'registered',
            [
                'username' => $username
            ]
        );

        if (count($result) == 1) {
            $timestamp = $result[0];
            return $this->timeStamptoDate($timestamp);
        }

        return null;
    }

    private function timeStamptoDate($timestamp): DateTime
    {
        $date = new DateTime();
        $date->setTimestamp($timestamp);
        return $date;
    }

    public function getEmployeeJoiningDate(int $employeeId): DateTime|null
    {
        $username = $this->database->select(
            'employee',
            'username',
            [
                'id' => $employeeId
            ]
        );
        
        if (count($username) == 1) {
            $username = reset($username);
            return $this->getJoiningDate($username);
        }

        return null;
    }

    public function getCurrentEmployeeDepartment(): int|null
    {
        $currentUser = $this->auth->getUsername();

        $result = $this->database->select(
            'employee',
            'deptid',
            [
                'username' => $currentUser
            ]
        );

        if (count($result) == 1) {
            return $result[0];
        }

        return null;
    }

    public function get_username()
    {
        return $this->auth->getUsername();
    }

    public function getSanitizedEmail(): string
    {
        $email = $this->auth->getEmail();
        $emailAddressParts = explode("@", $email);
        $employeeEmailId = str_replace(".", "", reset($emailAddressParts));
        $employeeEmail = join("@", [$employeeEmailId, end($emailAddressParts)]);

        return $employeeEmail;
    }

    public function forgot_password($username)
    {
        try {
            $this->resetRequestEmail = $this->database->select(
                'users',
                'email',
                [
                    'username' => $username
                ]
            );

            $this->username = $username;

            $this->resetRequestEmail = reset($this->resetRequestEmail);

            $this->auth->forgotPassword($this->resetRequestEmail, function ($selector, $token) {
                $this->pass_reset_email($selector, $token);
            });

            echo 'Request has been generated';
        } catch (InvalidEmailException $e) {
            return 'Invalid email address';
        } catch (EmailNotVerifiedException $e) {
            return 'Email not verified';
        } catch (ResetDisabledException $e) {
            return 'Password reset is disabled';
        } catch (TooManyRequestsException $e) {
            return 'Too many requests';
        }
    }

    private function pass_reset_email($selector, $token)
    {
        $company = new Company(0);
        $gmail = new GmailAuthenticator($company);
        $gmail = $gmail->getThreadsHelper();

        $resetData = "?selector=$selector&token=$token";
        $url = "https://doc.threadtapes.com/resetPassword" . rawurlencode($resetData);
        $send = $gmail->sendEmail(
            ['name' => $this->username, 'email' => $this->resetRequestEmail],
            'Password Reset Request',
            "Hello, you requested a password change event recently on DISIGN-DOC. Copy below link in your browser to reset your password. <br>$url"
        );

        if (reset($send->labelIds) === 'SENT') {
            http_response_code(200);
            echo 'email sent to ' . $this->username;
            return true;
        } else {
            http_response_code(500);
            return false;
        }
    }

    public function resend_forgot_request($email)
    {
        try {
            $this->auth->resendConfirmationForEmail($email, function ($selector, $token) {
                $this->pass_reset_email($selector, $token);
            });
        } catch (ConfirmationRequestNotFound $e) {
            die('No earlier request found that could be re-sent');
        } catch (TooManyRequestsException $e) {
            die('There have been too many requests -- try again later');
        }
    }

    public function logout()
    {
        try {
            $this->auth->logOutEverywhere();
        } catch (NotLoggedInException $e) {
            die('Not logged in');
        }
    }

    public function isUserAdmin()
    {
        return $this->auth->hasRole(Role::ADMIN);
    }

    public function get_url_selector_token(string $url)
    {
        $url_components = parse_url($url);
        parse_str($url_components['query'], $params);

        return $params;
    }

    public function reset_password(string $selector, string $token, string $password)
    {
        try {
            if ($this->auth->canResetPassword($selector, $token)) {
                $this->auth->resetPassword($selector, $token, $password);
                echo 'Password has been changed';
                return true;
            }
        } catch (NotLoggedInException $e) {
            die('Not logged in');
        } catch (InvalidPasswordException $e) {
            die('Invalid password(s)');
        } catch (TooManyRequestsException $e) {
            die('Too many requests');
        }
    }

    private function can_reset_password(string $selector, string $token)
    {
        return $this->auth->canResetPasswordOrThrow($selector, $token);
    }
}
