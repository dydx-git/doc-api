<?php

namespace Controller;

use Readers\ClientsReader;

class ClientController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == 'model') {
            $clientsReader = new ClientsReader($this->pdo);
            echo json_encode($clientsReader->Read());
        } elseif ($id == 'view') {
            echo $this->twig->render('/nav.html', [
                'title' => 'Clients',
                'username' => $this->authenticator->get_username()
            ]);
            echo $this->twig->render('/home/clients.html', [
                'username' => $this->authenticator->get_username()
            ]);
        }
    }

    public function createAction()
    {
        $_POST = array_filter($_POST);
        $parameters = [
            'name' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
            'paym' => null,
            'companyid' => null,
            'employeeid' => null
        ];

        foreach ($parameters as $key => $value) {
            if (array_key_exists($key, $_POST)) {
                $parameters[$key] = $_POST[$key];
            } else {
                unset($parameters[$key]);
            }
        }
        $this->database->insert(
            'client',
            $parameters
        );
    }

    public function updateAction()
    {
        $this->database->update(
            'client',
            [
                'name' => $_POST['client_name'],
                'email' => $_POST['client_email'],
                'phone' => $_POST['client_phone'],
                'employeeid' => $_POST['employee'],
                'companyid' => $_POST['company'],
                'paym' => $_POST['paym'],
                'address' => $_POST['client_address'],
                'istcrequired' => $_POST['is_tc']
            ],
            [
                'id' => $_POST['id']
            ]
        );
    }

    public function deleteAction()
    {
        $this->database->delete('client', ['id' => $_POST['id']]);
    }
}
