<?php

namespace Controller;

use DateTime;
use enums\Interval;
use enums\Weekday;
use enums\PartsOfDay;
use Exception;
use Readers\FollowupReader;

class FollowupController extends Controller
{
    
    public function writeAction() : bool
    {
        return false;
    }
    
    public function readAction() : bool
    {
        return false;
    }

    public function sendAction() : bool 
    {
        $reader = new FollowupReader();
        $data = $reader->read();
        return true;
    }

    private function ThrowErrorResponse() : bool
    {
        http_response_code(405);
        echo json_encode(false);
        return false;   
    }


    
}
