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
        $currentUser = $auth->get_username();
        $employeeId = $auth->getCurrentEmployeeId();

        $employeeId = $currentUser == 'admin' ? null : $employeeId;

        $goalTypeToFunctionMapping = [
            'clientcount' => 'getClientCountByEmployeeLastMonth',
            'designcount' => 'getEmployeeLastMonthDesignCount'
        ];
        $comparator = new Comparator();

        $goals = $reader->read();

        foreach ($goalTypeToFunctionMapping as $key => $value) {
            $results[$key] = call_user_func(array($comparator, $value));
            $zeroGoalAchievedEmployee = array_diff(array_keys($goals), array_column($results[$key], 'id'));
            foreach ($zeroGoalAchievedEmployee as $value) {
                $results[$key][] = [
                    'id' => $value,
                    'name' => null,
                    'count' => 0
                ];
            }
            foreach ($results[$key] as $result) {
                if (!array_key_exists($result['id'], $goals)) {
                    continue;
                }
                if (!array_key_exists($key, $goals[$result['id']]) || in_array($result['id'], $zeroGoalAchievedEmployee)) {
                    $result['count'] = 0;
                    $employeeGoal = 1;
                } else {
                    $employeeGoal = $goals[$result['id']][$key];
                }
                $finalResult[$result['id']][$key . 'Diff'] = round($result['count']*100/$employeeGoal, 1);
                if (!array_key_exists('name', $finalResult[$result['id']]) && !is_null($result['name'])) {
                    $finalResult[$result['id']]['name'] = $result['name'];
                }
            }
        }

        $finalResult ? http_response_code(200) : http_response_code(500);
        $finalResult = count($finalResult) == 1 ? reset($finalResult) : $finalResult;
        json_encode($finalResult);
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
