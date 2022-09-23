<?php

namespace Controller;

use Readers\LeadsReader;
use Writers\LeadsWriter;

class FollowupController extends Controller
{
    public function readAction($id = '')
    {
    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post) {
            echo json_encode(false);
            return false;
        }
    }
}
