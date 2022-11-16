<?php

namespace Controller;

use Readers\ScriptsReader;
use Writers\ScriptsWriter;

class ScriptController extends Controller
{
    public function readAction($id = null)
    {
        $reader = new ScriptsReader();
        echo json_encode($reader->Read($id));
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $writer = new ScriptsWriter();
        echo json_encode($writer->Write($post['title'], $post['content']));
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $writer = new ScriptsWriter();
        $result = $writer->Update($post['id'], $post['title'], $post['content']);
        $result ? http_response_code(200) : http_response_code(401);
        echo json_encode($result);
    }

    public function deleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $writer = new ScriptsWriter();
        echo json_encode($writer->Delete($post['id']));
    }
}
