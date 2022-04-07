<?php

namespace Controller;

use auth\Login;
use CSVToArray;
use DateTime;
use Medoo\Medoo;
use phpCSV;
use statistics\AveragesCalculator;
use statistics\CalculationHelper;
use statistics\Comparator;
use statistics\CompilationsGenerator;
use UploadHandler;
use utilities\WorkTimeCalculator;

class StatisticsController extends Controller
{
    private $clientMonthlyAverages;
    private $clientLastMonthData;

    public function avgWeeklyJobsAction()
    {
        $avgCalculator = new AveragesCalculator();
        echo json_encode($avgCalculator->getDesignsWeekly());
    }

    public function avgJobPriceAction()
    {
        $avgCalculator = new AveragesCalculator();
        echo json_encode($avgCalculator->getDesignPrice());
    }

    public function compareLastWeekJobsAction()
    {
        $comparator = new Comparator();
        echo json_encode($comparator->getLastTwoWeeksDesigns());
    }

    public function slowerClientsAction($mode = 'count')
    {
        $this->setClientMonthlyAverages($mode);
        $this->setClientsLastMonthData($mode);

        $stayingClients = array_intersect_key($this->clientLastMonthData, $this->clientMonthlyAverages);

        foreach ($stayingClients as $key => $value) {
            $diff = $this->clientMonthlyAverages[$key]['value'] - $value['value'];
            if ((float)$this->clientMonthlyAverages[$key]['value'] == 0) {
                unset($stayingClients[$key]);
                continue;
            }
            $percentSlower = ($diff / $this->clientMonthlyAverages[$key]['value']) * 100;
            if ($percentSlower >= 40) {
                $stayingClients[$key]['value'] = round($percentSlower);
            } else {
                unset($stayingClients[$key]);
            }
        }

        return array_values($stayingClients);
    }

    public function departingClientsAction($mode = 'count', int $id = 25)
    {
        $this->setClientMonthlyAverages($mode);
        $this->setClientsLastMonthData($mode);
        $departingClients = array_diff_key(
            $this->clientMonthlyAverages,
            $this->clientLastMonthData
        );

        foreach ($departingClients as $client) {
            if (strpos($client['name'], 'Deprecated') !== false) {
                continue;
            }

            $result[] = $client;
        }

        usort($result, function ($a, $b) {
            return $b['value'] <=> $a['value'];
        });

        return array_slice($result, 0, $id);
    }

    public function newClientsAction($mode = 'count')
    {
        $this->setClientMonthlyAverages($mode);
        $this->setClientsLastMonthData($mode);

        return array_values(array_diff_key($this->clientLastMonthData, $this->clientMonthlyAverages));
    }

    public function getTotalDesignsReceivedTodayAction()
    {
        $currentTime = new DateTime();
        $yesterday = new DateTime('-1 day');
        $currentTime->modify('-5 hours');
        if ($currentTime->format('d') === $yesterday->format('d')) {
            $baseTime = (new DateTime('4 AM'))->modify('-24 hours');
        } else {
            $baseTime = new DateTime('4 AM');
        }
        $headTime = new DateTime();

        $result = $this->database->count(
            'design',
            [
                'date[<>]' => [
                    $baseTime->format('Y-m-d H:i:s'), $headTime->format('Y-m-d H:i:s'),
                ],
            ]
        );

        echo json_encode($result);
    }

    public function revenueByCompanyAction()
    {
        $generator = new CompilationsGenerator();
        echo json_encode($generator->getLatestRevenueByCompany());
    }

    public function monthlyRevenueDetailsAction()
    {
        $revenue = $this->monthlyRevenueAction();
        $pending = $this->monthlyPendingAmountAction();

        $revenue = array_column($revenue, 'amount', 'date');
        $pending = array_column($pending, 'amount', 'date');

        foreach ($revenue as $key => $value) {
            $data['data']['revenue'][] = $value;
            $data['label'][] = $key;
            $data['data']['pending'][] =
                !array_key_exists($key, $pending) ? $value : round($value - $pending[$key], 2);
        }

        echo json_encode($data);
    }

    public function monthlyRevenueAction()
    {
        $generator = new CompilationsGenerator();
        return $generator->getTotalMonthlyRevenue();
    }

    public function oneTimeClientsAction()
    {
        echo json_encode($this->oneTimeClients());
    }

    public function oneTimeClients()
    {
        $generator = new CompilationsGenerator();
        return $generator->getOneTimeClients();
    }

    public function monthlyPendingAmountAction()
    {
        $generator = new CompilationsGenerator();
        return $generator->getMonthlyPendingAmount();
    }

    public function readAction($mode = 'count')
    {
        // calling these four functions in a sequence
        // as they depend on the same data. So, instead of
        // calculating the same data for each request. It's better
        // to do calculation/db fetching once and send all the data
        // in one request to the front end. These are public methods
        // so they can be called individually as well
        $topFiveClients = $this->topFiveClientsAction($mode);

        echo json_encode([
            'new' => $this->newClientsAction($mode),
            'departing' => $this->departingClientsAction($mode),
            'slow' => $this->slowerClientsAction($mode),
            'top' => [
                'label' => array_column($topFiveClients, 'name'),
                'data' => array_column($topFiveClients, 'value'),
                'company' => array_column($topFiveClients, 'companyid'),
            ]
        ]);
    }

    public function repWithMostNewClientsAction()
    {
        $comparator = new Comparator();
        echo json_encode($comparator->getMostNewClientsByEmployeeLastMonth());
    }

    public function topFiveClientsAction($mode = 'count')
    {
        $this->setClientsLastMonthData($mode);

        usort($this->clientLastMonthData, function ($a, $b) {
            return $b['value'] <=> $a['value'];
        });

        return array_slice($this->clientLastMonthData, 0, 5);
    }

    public function salesContributionByEmployeeAction($mode = 'count')
    {
        $generator = new CompilationsGenerator();
        echo json_encode($generator->getSalesContribution($mode == 'count' ? true : false));
    }

    public function vendorAverageAction()
    {
        $avgCalculator = new AveragesCalculator();
        $data = $avgCalculator->getVendorDesigns();

        $data['label'] = array_column($data, 'name');
        $data['data'] = array_column($data, 'avg');

        echo json_encode($data);
    }

    public function vendorSummaryAction($id = '', $idparent = '')
    {
        $date = new DateTime("first day of -{$idparent} month");
        $comparator = new Comparator();
        echo json_encode($comparator->getVendorSpecificSummary($id, $date));
    }

    public function workingDaysAction($id = '')
    {
        $firstDay = new DateTime("first day of -$id months");
        $lastDay = new DateTime("last day of -1 months");

        echo json_encode(WorkTimeCalculator::getWorkingDays($firstDay, $lastDay));
    }

    public function topClientsOfEmployeeAction()
    {
        $comparator = new Comparator();
        $data = $comparator->getEmployeeTopClientsLastWeek();

        $result['label'] = array_column($data, 'name');
        $result['data'] = array_column($data, 'count');

        echo json_encode($result);
    }

    public function designCountOfEmployeeAction()
    {
        $comparator = new Comparator();
        $data = $comparator->getEmployeeDesignCountEachWeek();
        $weekStart = new DateTime();

        usort($data, function ($a, $b) {
            return $a['week'] <=> $b['week'];
        });

        foreach ($data as $key => $value) {
            $data[$key]['week'] = ($weekStart->setISODate(substr($value['week'], 0, 4), substr($value['week'], -2)))->format('d M - ');
            $data[$key]['week'] .= ($weekStart->modify('+7 days'))->format('d M');
        }

        $result['label'] = array_column($data, 'week');
        $result['data'] = array_column($data, 'count');

        echo json_encode($result);
    }

    public function revenueAmountOfEmployeeAction()
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $date = WorkTimeCalculator::getStartAndEndDateForMonth();
        $clientRevenueAmount = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                '[>]employee' => ['client.employeeid' => 'id'],
            ],
            [
                'value' => Medoo::raw('SUM(`design`.`price`)')
            ],
            [
                'design.date[<>]' => [$date['baseTime']->format('Y-m-d'), $date['endTime']->format('Y-m-d')],
                'employee.id' => $employeeId,
                'GROUP' => 'employee.id'
            ]
        );
        if (count($clientRevenueAmount) > 0)
            echo json_encode(reset($clientRevenueAmount)['value']);
    }

    public function callsHistoryAggregateAction()
    {
        $converter = new CSVToArray(";");

        $now = (new DateTime('-1 month'))->format('Y-m');
        $employeeId = $this->authenticator->getCurrentEmployeeId();

        try {
            $converter->setFile(__DIR__ . "/../../.calls/$now/$employeeId.csv");
            $converter->parse();
            $rawData = $converter->getArray();

            $result = [
                "validCallCount" => 0,
                "invalidCallCount" => 0,
                "avgCallsPerDay" => 0,
                "chartData" => []
            ];
            $groupedByDay = [];
            foreach ($rawData as $row) {
                if (!$row["Date"] || !$row["Duration"]) {
                    continue;
                }
                $day = (new DateTime(str_replace("\"", "", $row['Date'])))->format("D/d");
                $callType = CalculationHelper::convertTimeStringToSeconds($row["Duration"]) > 5 ? "valid" : "invalid";
                $groupedByDay[$day][] = $callType;
            }
            $callTypeCount = array_map("array_count_values", $groupedByDay);
            $validCallsData = array_column($callTypeCount, "valid");
            $invalidCallsData = array_column($callTypeCount, "invalid");
            $result["validCallCount"] = array_sum($validCallsData);
            $result["invalidCallCount"] = array_sum(array_column($callTypeCount, "invalid"));
            $result["avgCallsPerDay"] = $result["validCallCount"] / count($groupedByDay);
            $result["chartData"]["label"] = array_keys($groupedByDay);
            $result["chartData"]["validData"] = $validCallsData;
            $result["chartData"]["invalidData"] = $invalidCallsData;

            echo json_encode($result);
        } catch (\Throwable $th) {
            echo json_encode($th->getMessage());
        }
    }

    private function setClientsLastMonthData($mode = 'count')
    {
        if ($this->clientLastMonthData) return;
        $generator = new CompilationsGenerator();
        $this->clientLastMonthData = $mode == 'count' ? $generator->getClientDesignsLastMonth() : $generator->getClientRevenueLastMonth();
    }

    private function setClientMonthlyAverages($mode = 'count')
    {
        if ($this->clientMonthlyAverages) {
            return;
        }
        $avgCalculator = new AveragesCalculator();
        $this->clientMonthlyAverages =  $mode == 'count' ? $avgCalculator->getClientDesigns() : $avgCalculator->getClientRevenue();
    }
}
