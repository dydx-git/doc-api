<?php

namespace Controller;

use Readers\LeadsReader;
use Writers\LeadsWriter;

class LeadsController extends Controller
{
    public function readAction($id = '')
    {
        $leadsReader = new LeadsReader();
        $data = $leadsReader->Read((int) $id);
        $data = reset($data); // gets the first element in the array
        echo $data ? json_encode($data['content']) : '';
    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $leadsWriter = new LeadsWriter();

        if (!$post) {
            echo json_encode(false);
            return false;
        }
        if (!$leadsWriter->Write((int)$post->pageNum, $post->content)) {
            http_response_code(500);
            echo json_encode('something went wrong');
            return false;
        }
        echo json_encode(true);
        return true;
    }
}
