<?php

namespace Controller;

use Readers\PayrollReader;
use Writers\PayrollWriter;

class PayrollController extends Controller
{
    public function readAction($id = null)
    {
        $reader = new PayrollReader();
        $data = $reader->Read();
        ob_end_clean();
        echo json_encode($data, JSON_NUMERIC_CHECK);
    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $writer = new PayrollWriter();
        if (!$writer->Write($post)) {
            http_response_code(500);
        }
    }
}
