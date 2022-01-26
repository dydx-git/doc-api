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
        echo json_encode($writer->Update($post['id'], $post['title'], $post['content']));
    }

    public function deleteAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $writer = new ScriptsWriter();
        echo json_encode($writer->Delete($post['id']));
    }
}
