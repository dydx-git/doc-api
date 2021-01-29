<?php

namespace Controller;

use auth\Login;
use Readers\GoalsReader;
use statistics\Comparator;

class GoalController extends Controller
{
    public function readAction()
    {
        $reader = new GoalsReader();

        $auth = new Login();
        $auth->authenticate('admin', 'AugmentinCOVID');
        $currentUser = $auth->get_username();
        $employeeId = $auth->getCurrentEmployeeId();

        $employeeId = $currentUser == 'admin' ? null : $employeeId;

        $goalTypeToFunctionMapping = [
            'clientcount' => 'getClientCountByEmployeeLastMonth',
            'designcount' => 'getEmployeeLastMonthDesignCount'
        ];
        $comparator = new Comparator();

        $goals = $reader->read();

        foreach ($goals as $goal) {
            foreach ($goal as $key => $value) {
                if (!array_key_exists($key, $goalTypeToFunctionMapping)) {
                    continue;
                }
                $results[$key] = call_user_func(array($comparator, $goalTypeToFunctionMapping[$key]));
                foreach ($results[$key] as $result) {
                    $finalResult[$goal['employeeid']][$key . 'Diff'] = $goal[$key] - $result['count'];
                }
            }
        }
    }

    private function readAll()
    {
        # code...
    }

    private function readSingleEmployee()
    {
        # code...
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $post = array_filter($post);

        $parameters = [
            'clientcount' => null,
            'invoicethreshold' => null,
            'designcount' => null,
            'employeeid' => null
        ];

        foreach ($parameters as $key => $value) {
            if (array_key_exists($key, $post)) {
                $parameters[$key] = $post[$key];
            } else {
                unset($parameters[$key]);
            }
        }

        $result = $this->database->insert(
            'design',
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
                'designcount' => $post['designcount'],
                'clientcount' => $post['clientcount'],
                'invoicethreshold' => $post['invoicethreshold'],
                'employeeid' => $post['employeeid']
            ],
            [
                'id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }
}
