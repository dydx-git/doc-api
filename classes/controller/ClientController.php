<?php

namespace Controller;

use Readers\ClientsReader;

class ClientController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == "model") {
            $clientsReader = new ClientsReader($this->pdo);
            echo json_encode($clientsReader->Read());
        } elseif ($id == "view") {
            echo $this->twig->render('/nav.html', [
                'title' => 'Clients',
                'username' => $this->authenticator->get_username()
            ]);
            echo $this->twig->render('/home/clients.html', [
                'username' => $this->authenticator->get_username()
            ]);
        }
    }
}
