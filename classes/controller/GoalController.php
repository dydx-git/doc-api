<?php

namespace Controller;

use auth\Login;
use DateTime;
use MonthlyRevenueChangeCalculator;
use Readers\GoalsReader;
use statistics\CalculationHelper;
use statistics\Comparator;
use Throwable;
use UploadHandler;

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
        $month *= -1;
        if ($month === 0) {
            $approvedOnly = true;
        } else {
            $approvedOnly = false;
        }

        $goals = $reader->read($includeAllEmployees ?? false, $month, $monthlyDayThreshold, $approvedOnly);
        $finalResult = null;

        foreach ($goalTypeToFunctionMapping as $key => $value) {
            $results[$key] = call_user_func_array([$comparator, $value], [$month, $monthlyDayThreshold]);
            $zeroGoalAchievedEmployee = array_diff(array_keys($goals), array_column($results[$key], 'id'));
            foreach ($zeroGoalAchievedEmployee as $employee) {
                $results[$key][] = [
                    'id' => $employee,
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
                $finalResult[$result['id']][$key . 'Percentage'] = round($result['count'] * 100 / $employeeGoal, 1);
                $finalResult[$result['id']][$key . 'Diff'] = $result['count'];
                $finalResult[$result['id']][$key . 'Goal'] = $employeeGoal;
                $finalResult[$result['id']]['is' . $key . 'GoalComplete'] = $reader->isGoalComplete($result['count'], $employeeGoal);
                $finalResult[$result['id']]['invoicethreshold'] = array_key_exists('invoicethreshold', $employeeGoalData) ? $employeeGoalData['invoicethreshold'] : 0;
                $finalResult[$result['id']]['reward'] = array_key_exists('reward', $employeeGoalData) ? $employeeGoalData['reward'] : 0;
                $finalResult[$result['id']]['date'] = array_key_exists('date', $employeeGoalData) ? $employeeGoalData['date'] : 0;
                if (!array_key_exists('name', $finalResult[$result['id']]) && !is_null($result['name'])) {
                    $finalResult[$result['id']]['name'] = $result['name'];
                }
            }
        }

        $finalResult ? http_response_code(200) : http_response_code(500);
        $finalResult = $finalResult && count($finalResult) == 1 ? reset($finalResult) : $finalResult;

        if (!$finalResult) {
            http_response_code(404);
        } else {
            echo json_encode($finalResult);
        }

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

        if ((new DateTime())->format('d') > $goalCreationLimitDate) {
            echo json_encode("");
            http_response_code(406);
            return false;
        }

        $goals = $reader->read(false, -1, 1, false);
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

        if ($reader->isStreakActive()) {
            $goals['reward'] += 500;
        } elseif ($lastCompletedGoalMonth == 1) {
            $goals['reward'] += 200;
        } elseif ($lastCompletedGoalMonth != 2) {
            $goals['reward'] -= round($goals['reward'] * ($lastCompletedGoalMonth - 1) / (10 * 2)); // replace this with a worthy metric
        }

        if ($goals['reward'] <= 0) {
            $goals['reward'] = 200;
        }

        $designCountWithoutIncrease = $goals['designcountGoal'];

        $seasonsCalculator = new MonthlyRevenueChangeCalculator();
        $seasonalChange = $seasonsCalculator->getPercentChange(new DateTime("-$lastCompletedGoalMonth month"), new DateTime());
        if ($seasonalChange < 0) {
            $goals['designcountGoal'] += $increaseDesignCountBy;
        }
        $goals['designcountGoal'] += round($designCountWithoutIncrease * $seasonalChange / 100);

        $goals = $this->adjustMetricByPreviousPerformance($goals);

        if (!$goals) {
            echo json_encode("incorrect input");
            http_response_code(405);
            return false;
        }

        $goals['action'] = 'Create';

        ob_clean();

        echo json_encode($goals);
        return $goals;
    }

    private function adjustMetricByPreviousPerformance(array $goals): bool|array
    {
        $comparator = new Comparator();
        $designCountResult = $comparator->getEmployeeLastMonthDesignCount(-1, 30);
        $designCountResult = (count($designCountResult) == 1 ? reset($designCountResult) : 0);
        $designCount = 0;
        if ($designCountResult && array_key_exists('count', $designCountResult)) {
            $designCount = $designCountResult['count'];
        }

        $clientCountResult = $comparator->getClientCountByEmployeeLastMonth(-1, 30);
        $clientCountResult = (count($clientCountResult) == 1 ? reset($clientCountResult) : 0);
        $clientCount = 0;
        if ($clientCountResult && array_key_exists('count', $clientCountResult)) {
            $clientCount = $clientCountResult['count'];
        }

        $reward = $goals['reward'];
        $designCountGoal = $goals['designcountGoal'];
        $clientCountGoal = $goals['clientcountGoal'];

        if (!$designCountGoal || !$clientCountGoal) {
            return false;
        }

        // from ln 162-168, I think I'm eliminating $designCountGoal by first dividing then multiplying it. so it's basically the avg already
        $designCountToGoalRatio = (($designCount + $goals['designcountDiff']) / 2) / $designCountGoal;
        $clientCountToGoalRatio = (($clientCount + $goals['clientcountDiff']) / 2) / $clientCountGoal;
        if ($designCountToGoalRatio) {
            $reward *= $designCountToGoalRatio;
            $designCountGoal *= $designCountToGoalRatio;
        }
        if ($clientCountToGoalRatio) {
            $clientCountGoal *= $clientCountToGoalRatio;
        }

        if ($designCountGoal > 50) {
            $goals['reward'] = CalculationHelper::roundUpToNearestHundred($reward);
        }
        $goals['designcountGoal'] = (int)$designCountGoal;
        $goals['clientcountGoal'] = round($clientCountGoal);

        return $goals;
    }

    private function readLastCompletedGoal()
    {
        $reader = new GoalsReader();
        $month = $reader->monthsSinceLastGoalCompleted();
        if (!$month) {
            return false;
        }

        $goals = $this->readAction(false, $month);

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
        } catch (Throwable $th) {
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
            if ($_POST['partIndex'] === $_POST['totalParts'] && $_POST['totalParts'] > 1) {
                $result = $uploader->combineChunks(__DIR__ . "/../../.calls", "$now/$employeeId/$employeeId.csv");
            }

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

        $hasGoal = $this->database->has('goal', ['employeeid' => $employeeId, 'date' => (new DateTime())->format('Y-m-04')]);

        if ($hasGoal) {
            http_response_code(403);
            return false;
        }

        $data = [
            'clientcount' => round($post['clientcount']),
            'invoicethreshold' => 10,
            'designcount' => round($post['designcount']),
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
                'designcount' => round($post['designcount']),
                'clientcount' => round($post['clientcount']),
                'reward' => round($post['reward'])
            ],
            [
                'id' => $post['id']
            ]
        )->rowCount() !== 0 ? true : false;

        echo json_encode($result);
    }
}
