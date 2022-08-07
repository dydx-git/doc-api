<?php

namespace Controller;

use auth\Login;
use DateTime;
use MonthlyRevenueChangeCalculator;
use Readers\GoalsReader;
use statistics\Comparator;
use UploadHandler;
use utilities\WorkTimeCalculator;

class GoalController extends Controller
{
    public function readAction(bool $includeAllEmployees = null, int $month = null)
    {
        $reader = new GoalsReader();

        $goalTypeToFunctionMapping = [
            'clientcount' => 'getClientCountByEmployeeLastMonth',
            'designcount' => 'getEmployeeLastMonthDesignCount'
        ];
        $comparator = new Comparator();

        $monthlyDayThreshold = 30;
        $month = $month ?? 0;
        if ($month == 0) $monthlyDayThreshold = 1;
        $month *= -1;

        $goals = $reader->Read($includeAllEmployees ?? false, $month, $monthlyDayThreshold, false);
        $finalResult = null;

        foreach ($goalTypeToFunctionMapping as $key => $value) {
            $results[$key] = call_user_func_array([$comparator, $value], [$month, $monthlyDayThreshold]);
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
                $employeeGoalData = $goals[$result['id']];
                if (!array_key_exists($key, $employeeGoalData)) {
                    $result['count'] = 0;
                    $employeeGoal = 10000; // any arbitrary value to indicate this employee goal does not exist
                } else {
                    $employeeGoal = $employeeGoalData[$key];
                }
                $diff = $employeeGoal - $result['count'];
                $finalResult[$result['id']][$key . 'Percentage'] = $diff <= 0 ? 100 : round($result['count'] * 100 / $employeeGoal, 1);
                $finalResult[$result['id']][$key . 'Diff'] = ($employeeGoal == 10000) ? 0 : $result['count'];
                $finalResult[$result['id']][$key . 'Goal'] = ($employeeGoal == 10000) ? 0 : $employeeGoal;
                $finalResult[$result['id']]['invoicethreshold'] = array_key_exists('invoicethreshold', $employeeGoalData) ? $employeeGoalData['invoicethreshold'] : 0;
                $finalResult[$result['id']]['reward'] = array_key_exists('reward', $employeeGoalData) ? $employeeGoalData['reward'] : 0;
                if (!array_key_exists('name', $finalResult[$result['id']]) && !is_null($result['name']))
                    $finalResult[$result['id']]['name'] = $result['name'];
            }
        }

        $finalResult ? http_response_code(200) : http_response_code(500);
        $finalResult = $finalResult && count($finalResult) == 1 ? reset($finalResult) : $finalResult;

        if (!$finalResult) http_response_code(404);
        else echo json_encode($finalResult);

        return $finalResult;
    }

    public function markFileAsFinalAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $filePath = __DIR__ .  $post['filePath'];
        $pathInfo = pathinfo($filePath);
        $newFilePath = $pathInfo['dirname'] . DIRECTORY_SEPARATOR . $pathInfo['filename'] . '-final.' . $pathInfo['extension'];
        if (!copy($filePath, $newFilePath)) {
            http_response_code(500);
        }
    }

    public function createOrUpdateAction()
    {
        $reader = new GoalsReader();

        $goalCreationLimitDate = 10;
        $increaseDesignCountBy = 30;
        $increaseClientCountBy = 1;

        if ((new DateTime())->format('d') > $goalCreationLimitDate) {
            echo json_encode("");
            http_response_code(406);
            return false;
        }

        $goals = $reader->Read(false, -1, 1, false);
        $goals = reset($goals);

        if ($goals) {
            $goals['action'] = 'Edit';
            echo json_encode($goals);
            return $goals;
        }
        $goals = $this->readLastCompletedGoal();

        if (!$goals) {
            echo json_encode("");
            http_response_code(404);
            return false;
        }

        $lastCompletedGoalMonth = $goals['monthsSince'];

        $increaseDesignCountBy /= $goals['monthsSince'];

        if ($reader->isStreakActive($goals)) {
            $goals['reward'] += 500;
        } else if ($lastCompletedGoalMonth == 1) {
            $goals['reward'] += 200;
        } else if ($lastCompletedGoalMonth != 2) {
            $goals['reward'] -= round($goals['reward'] * $lastCompletedGoalMonth / (10*2)); // replace this with a worthy metric
        }

        $designCountWithoutIncrease = $goals['designcountGoal'];

        $seasonsCalculator = new MonthlyRevenueChangeCalculator();
        $seasonalChange = $seasonsCalculator->getPercentChange(new DateTime("-$lastCompletedGoalMonth month"), new DateTime());
        if ($seasonalChange < 0) $goals['designcountGoal'] += $increaseDesignCountBy;
        $goals['designcountGoal'] += round($designCountWithoutIncrease * $seasonalChange / 100);
        
        $goals = $this->adjustMetricByPreviousPerformance($goals);
        $goals['clientcountGoal'] += $increaseClientCountBy;
        
        $goals['action'] = 'Create';

        ob_clean();
        
        echo json_encode($goals);
        return $goals;
    }

    private function adjustMetricByPreviousPerformance(array $goals) 
    {
        
        $reward = $goals['reward'];
        $designCount = $goals['designcountGoal'];
        $clientCount = $goals['clientcountGoal'];

        $reward *= $goals['designcountPercentage'] / 100;
        $designCount *= $goals['designcountPercentage'] / 100;
        $clientCount *= $goals['clientcountPercentage'] / 100;

        if ($designCount > 50) $goals['reward'] = round($reward);
        $goals['designcountGoal'] = round($designCount);
        $goals['clientcountGoal'] = round($clientCount);

        return $goals;
    }

    private function readLastCompletedGoal()
    {
        $reader = new GoalsReader();
        $month = $reader->monthsSinceLastGoalCompleted();
        if (!$month) return false;

        $goals = $this->readAction(false, $month, 30);

        $goals['monthsSince'] = $month;
        return $goals;
    }

    public function writeAction()
    {
        $lastMonth = new DateTime('-1 month');
        $goals = $this->readAction(true, 1);
        $goals = $goals ?? [];

        try {
            foreach ($goals as $employeeid => $goal) {
                $this->database->update(
                    'goal',
                    [
                        'percent_complete' => $goal["designcountPercentage"]
                    ],
                    [
                        'date' => $lastMonth->format('Y-m-04'),
                        'employeeid' => $employeeid
                    ]
                );
            }
        } catch (\Throwable $th) {
            echo json_encode('false');
            http_response_code(500);
            return false;
        }
        echo json_encode('true');
        return true;
    }

    public function uploadCsvAction()
    {
        $uploader = new UploadHandler();
        $now = (new DateTime('-1 month'))->format('Y-m');

        $uploader->sizeLimit = 26214400; // 25MB
        $result = false;
        $method = $_SERVER["REQUEST_METHOD"];

        if ($method == "POST") {
            $employeeId = $this->authenticator->getCurrentEmployeeId();
            $result = $uploader->handleUpload(__DIR__ . "/../../.calls", "$now/$employeeId.csv");
            if ($_POST['partIndex'] === $_POST['totalParts'] && $_POST['totalParts'] > 1)
                $result = $uploader->combineChunks(__DIR__ . "/../../.calls", "$now/$employeeId/$employeeId.csv");

            $result["uploadName"] = $uploader->getUploadName();
        }
        echo json_encode($result);
    }

    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $post = array_filter($post);

        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $data = [
            'clientcount' => $post['clientcount'],
            'invoicethreshold' => 10,
            'designcount' => $post['designcount'],
            'employeeid' => $employeeId,
            'reward' => $post['reward'],
            'call_minutes' => $post['callMinutes'],
            'date' => (new DateTime())->format('Y-m-04'),
            'approved' => 0
        ];

        $result = $this->database->insert(
            'goal',
            $data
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
                'invoicethreshold' => 10
            ],
            [
                'id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }
}
