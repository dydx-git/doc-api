<?php

namespace Controller;

class UserController extends Controller
{
    public function readAction()
    {
        $avatar = $this->database->select(
            'employee',
            'avatar',
            [
                'id' => $this->authenticator->getCurrentEmployeeId()
            ]
        );
        $userData = [
            'username' => $this->authenticator->get_username(),
            'avatar' => reset($avatar)
        ];
        echo json_encode($userData);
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
        $post = json_decode(file_get_contents('php://input'), true);

        $this->authenticator->forgot_password($post['username']);
    }

    public function resetPasswordAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        var_dump($this->authenticator->reset_password($post['selector'], $post['token'], $post['password']));
    }

    public function logoutAction()
    {
        $this->authenticator->logout();
    }
}
