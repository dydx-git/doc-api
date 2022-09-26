<?php

namespace Controller;

use Readers\LeadsReader;
use Writers\LeadsWriter;
use enums\Interval;
use enums\Weekday;
use enums\PartsOfDay;


class FollowupController extends Controller
{
    public function readAction($id = '')
    {

    }

    public function writeAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!$post)
            return $this->ThrowErrorResponse();

        $result = $this->GetParsedEnums($post);
        if (!$result)
            return $this->ThrowErrorResponse();

        [$interval, $weekday, $partOfDay] = $result;

        $this->database->insert('scheduled_email', [
            'interval' => $interval,
            'weekday' => $weekday,
            'part_of_day' => $partOfDay,
            'email' => $post['email'],
            'clientid' => $post['clientid'],
            'templateid' => $post['templateid'],,
            'employeeid' => $this->authenticator->getEmployeeId()
        ]);
    }

    private function GetParsedEnums() : array|false
    {
        if (!$post['interval'] || !$post['weekday'], || !$post['partOfDay']) return false;

        try {
            $interval = new Interval($post['interval']);
            $weekday = new Weekday($post['weekday']);
            $partOfDay = new PartsOfDay($post['partOfDay']);
        } catch {
            return false;
        }

        return [$interval, $weekday, $partOfDay];
    }

    private function ThrowErrorResponse() : bool
    {
        http_response_code(405);
        echo json_encode(false);
        return false;   
    }
}
