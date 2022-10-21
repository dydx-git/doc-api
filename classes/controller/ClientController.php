<?php

namespace Controller;

use DateTime;
use Readers\ClientsReader;

class ClientController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        $clientsReader = new ClientsReader();
        echo json_encode($clientsReader->Read());
    }

    public function readMinimalAction($column1, $column2, $column3)
    {
        $clientsReader = new ClientsReader();
        echo json_encode($clientsReader->readColumns([$column1, $column2, $column3]));
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $post = array_filter($post);

        $parameters = [
            'name' => null,
            'email' => null,
            'phone' => null,
            'address' => null,
            'paym' => null,
            'order_notes' => null,
            'companyid' => null,
            'employeeid' => null,
            'isflatrate' => null,
            'pptprice' => null,
            'istcrequired' => null,
            'emergencymode' => null,
        ];

        foreach ($parameters as $key => $value) {
            if (array_key_exists($key, $post)) {
                $parameters[$key] = $post[$key];
            } else {
                unset($parameters[$key]);
            }
        }

        if (!isset($post['name'], $post['phone'], $post['paym'], $post['companyid'], $post['employeeid'])) {
            http_response_code(400);
            echo json_encode("some required parameters are missing.\r\nRequest not completed");
            return false;
        }

        $result = $this->database->insert(
            'client',
            $parameters
        )->rowCount() !== 0 ? true : false;

        $result ? http_response_code(201) : http_response_code(500);
        echo json_encode($result);
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->database->update(
            'client',
            [
                'name' => trim($post['name']),
                'email' => trim($post['email']),
                'phone' => trim($post['phone']),
                'employeeid' => $post['employeeid'],
                'companyid' => $post['companyid'],
                'paym' => $post['paym'],
                'address' => trim($post['address']),
                'order_notes' => trim($post['orderNotes'] ?? ""),
                'isflatrate' => $post['isflatrate'],
                'istcrequired' => $post['istcrequired'],
                'emergencymode' => $post['emergencymode'],
                'pptprice' => $post['pptprice']
            ],
            [
                'id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }

    public function updateLastCalledAction(int $id)
    {
        return $this->database->update('follow_up', ['last_called' => (new DateTime())->format('Y-m-d H:i:s')], ['id' => $id]);
    }

    public function deleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $this->database->delete('client', ['id' => $post['id']]);
    }

    public function priceAction()
    {
        $clientsReader = new ClientsReader();
        echo json_encode($clientsReader->getRegularPrice());
    }

    public function variablePricingAction()
    {
        $data = array_column($this->database->select('client', ['pptprice', 'id'], ['isflatrate' => 0]), 'pptprice', 'id');
        echo json_encode($data);
    }

    public function emailAction(int $id)
    {
        $data = $this->database->select('client', 'email', ['id' => $id]);
        echo json_encode(reset($data));
    }
}
