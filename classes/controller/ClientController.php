<?php

namespace Controller;
use Models\ClientsReader;

class ClientController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == "model") {
            $clientsReader = new ClientsReader($this->pdo);
            echo json_encode($clientsReader->Read());
        } elseif ($id == "view") {
            require_once __DIR__ . '/../../templates/nav.html.php';
            require_once __DIR__ . '/../../templates/home/clients.html.php';
        }
    }
}
