<?php

namespace Controller;

use auth\Login;
use CSVToArray;
use DateTime;
use Medoo\Medoo;
use phpCSV;
use Readers\FilesReader;
use statistics\AveragesCalculator;
use statistics\Comparator;
use statistics\CompilationsGenerator;
use Throwable;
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

        usort(
            $result,
            function ($a, $b) {
                return $b['value'] <=> $a['value'];
            }
        );

        return array_slice($result, 0, $id);
    }

    public function newClientsAction($mode = 'count')
    {
        $this->setClientMonthlyAverages($mode);
        $this->setClientsLastMonthData($mode);

        return array_values(array_diff_key($this->clientLastMonthData, $this->clientMonthlyAverages));
    }

    public function newClientByMonthAction(string $monthYear = null): array
    {
        $monthYear ??= WorkTimeCalculator::getPreviousMonth()->format('Ym');
        $result = $this->database->select(
            'client',
            'id',
            Medoo::raw(
                'WHERE
                EXTRACT(YEAR_MONTH FROM `date_added`) = :previousMonth
                AND employeeid = :employeeId',
                [
                    ':previousMonth' => $monthYear,
                    ':employeeId' => $this->authenticator->getCurrentEmployeeId()
                ]
            )
        );
        if (!$result) {
            $result = [];
        }

        echo json_encode($result, JSON_NUMERIC_CHECK);
        return $result;
    }

    public function designCategoryPercentByClientAction(int $clientId): array
    {
        $designsByDept = $this->database->select(
            'design',
            [
                '[><]vendor' => ['vendorid' => 'id'],
                '[><]department' => ['vendor.deptid' => 'id']
            ],
            [
                'department.name',
                'count' => Medoo::raw('COUNT(*)')
            ],
            [
                'clientid' => $clientId,
                'GROUP' => ['deptid', 'clientid']
            ]
        );

        if (!$designsByDept) {
            $designsByDept = [];
        }
        $total = 0;
        foreach ($designsByDept as $design) {
            $total += $design['count'];
        }
        $designsByDept = array_column($designsByDept, 'count', 'name');
        $designs = [];
        foreach ($designsByDept as $key => $design) {
            $designs[$key] = round(($design / $total) * 100);
        }

        echo json_encode($designs);
        return $designs;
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

        $data = [];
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
        $generator = new CompilationsGenerator();
        $data = $generator->getOneTimeClients();
        echo json_encode($data);

        return $data;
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
        $new = $this->newClientsAction($mode);
        $departing = $this->departingClientsAction($mode);
        $slow = $this->slowerClientsAction($mode);
        $topFiveClients = $this->topFiveClientsAction($mode);
        echo json_encode(
            [
                'new' => $new,
                'departing' => $departing,
                'slow' => $slow,
                'top' => [
                    'label' => array_column($topFiveClients, 'name'),
                    'data' => array_column($topFiveClients, 'value'),
                    'company' => array_column($topFiveClients, 'companyid'),
                ]
            ]
        );
    }

    public function repWithMostNewClientsAction()
    {
        $comparator = new Comparator();
        echo json_encode($comparator->getMostNewClientsByEmployeeLastMonth());
    }

    public function topFiveClientsAction($mode = 'count')
    {
        $this->setClientsLastMonthData($mode);

        usort(
            $this->clientLastMonthData,
            function ($a, $b) {
                return $b['value'] <=> $a['value'];
            }
        );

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

    public function workingDaysAction($id = null)
    {
        $id ??= 0;
        $firstDay = new DateTime("first day of -$id months");
        $lastDay = new DateTime("last day of -$id months");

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

        usort(
            $data,
            function ($a, $b) {
                return $a['week'] <=> $b['week'];
            }
        );

        foreach ($data as $key => $value) {
            $data[$key]['week'] = ($weekStart->setISODate(substr($value['week'], 0, 4), substr($value['week'], -2)))->format('d M - ');
            $data[$key]['week'] .= ($weekStart->modify('+7 days'))->format('d M');
        }

        $result['label'] = array_column($data, 'week');
        $result['data'] = array_column($data, 'count');

        echo json_encode($result);
    }

    public function revenueAmountOfEmployeeAction(int $month = null, int $dayThreshold = null)
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();

        $month ??= -1;
        $dayThreshold ??= 1;
        $date ??= WorkTimeCalculator::getStartAndEndDateForMonth($month, $dayThreshold);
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
                'design.date[<>]' => [$date['baseTime']->format('Y-m-d'), $date['endTime']->format('Y-m-d 23:59:59')],
                'employee.id' => $employeeId,
                'GROUP' => 'employee.id'
            ]
        );
        if (count($clientRevenueAmount) > 0) {
            echo json_encode(reset($clientRevenueAmount)['value']);
            return reset($clientRevenueAmount)['value'];
        }
        echo json_encode(0);
        return 0;
    }

    public function callsHistoryAggregate(int $month = null, DateTime $date = null)
    {
        $converter = new CSVToArray(";");

        $month = $month ?? -1;
        $now = new DateTime("$month month");

        if ($date) {
            $now = $date;
        }

        $reader = new FilesReader("/../../.calls");

        try {
            $filePathInfo = $reader->getCsvFilePath($now);
            if (!$filePathInfo) {
                return false;
            }
            $converter->setFile(__DIR__ . $filePathInfo['partial']);
            $converter->parse();
            $rawData = $converter->getArray();

            $calculator = new AveragesCalculator();
            $result = $calculator->getCallsHistory($rawData);
            $result['filePath'] = $filePathInfo['partial'];

            echo json_encode($result);

            return $result;
        } catch (Throwable $th) {
            echo json_encode("");
            error_log($th->getMessage());
            http_response_code(500);
            return false;
        }
    }

    public function callsHistoryAggregateAction(int $month = null, DateTime $date = null)
    {
        $calls = $this->callsHistoryAggregate($month, $date);
        if (!$calls) {
            http_response_code(404);
        }
    }

    private function setClientsLastMonthData($mode = 'count')
    {
        if ($this->clientLastMonthData) {
            return;
        }
        $generator = new CompilationsGenerator();
        $this->clientLastMonthData = $mode == 'count' ? $generator->getClientDesignsLastMonth() : $generator->getClientRevenueLastMonth();
    }

    private function setClientMonthlyAverages($mode = 'count')
    {
        if ($this->clientMonthlyAverages) {
            return;
        }
        $avgCalculator = new AveragesCalculator();
        $this->clientMonthlyAverages = $mode == 'count' ? $avgCalculator->getClientDesigns() : $avgCalculator->getClientRevenue();
    }
}
