<?php

namespace Controller;

use Readers\LeadsReader;
use Writers\LeadsWriter;

use function GuzzleHttp\json_encode;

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
        $post = json_decode(file_get_contents('php://input'));

        $leadsWriter = new LeadsWriter();

        if (!$post) {
            echo json_encode(false);
            return false;
        }
        echo json_encode($leadsWriter->Write((int)$post->pageNum, $post->content));
    }
}
