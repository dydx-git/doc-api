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
        echo json_encode($this->authenticator->isUserLoggedIn());
    }

    public function loginAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        echo json_encode($this->authenticator->authenticate($post['username'], $post['password']));
    }
}
