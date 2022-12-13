<?php

namespace Controller;

use auth\Login;

class UserController extends Controller
{
    public function readAction($id = null)
    {
        if ($id == null) {
            $employeeId = $this->authenticator->getCurrentEmployeeId();

            $rawData = $this->database->select(
                'employee',
                [
                    'name',
                    'avatar',
                    'accent_color',
                    'second_color'
                ],
                [
                    'id' => $employeeId
                ]
            );

            $rawData = reset($rawData);
            $userData = [
                'id' => $employeeId,
                'name' => $rawData['name'],
                'username' => $this->authenticator->get_username(),
                'avatar' => $rawData['avatar'],
                'accent_color' => $rawData['accent_color'],
                'second_color' => $rawData['second_color']
            ];
            $userData['isUserAdmin'] = $this->authenticator->isUserAdmin();
        } else {
            $data = $this->database->select(
                'users',
                [
                    'username',
                    'password'
                ],
                [
                    'id' => $id
                ]
            );
            $userData = reset($data);
        }
        echo json_encode($userData);
    }

    public function preferredColorsAction(string $username = null)
    {
        if ($username == null) {
            $userData = $this->database->select(
                'employee',
                [
                    'name' => [
                        'accent_color',
                        'second_color'
                    ]
                ],
                [
                    'accent_color[!]' => null
                ]
            );
            echo json_encode($userData);
            return true;
        }

        $userData = $this->database->select('employee', ['accent_color', 'second_color'], ['id' => $this->authenticator->getCurrentEmployeeId()]);
        echo json_encode(reset($userData));
        return true;
    }

    public function statusAction()
    {
        $result = $this->authenticator->isUserLoggedIn();

        $result ? http_response_code(201) : http_response_code(401);
        echo json_encode($result);
    }

    public function loginAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->authenticator->authenticate($post['username'], $post['password']);

        $result === true ? http_response_code(201) : http_response_code(401);
        echo json_encode($result);
    }

    public function forgotPasswordAction()
    {
        $auth = new Login();

        $post = json_decode(file_get_contents('php://input'), true);
        if ($auth->isUserAdmin()) {
            echo json_encode("admin password reset not allowed");
            return false;
        }
        $this->authenticator->forgot_password($post['username']);
    }

    public function resetPasswordAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        return $this->authenticator->reset_password($post['selector'], $post['token'], $post['password']);
    }

    public function logoutAction()
    {
        $this->authenticator->logout();
    }
}
