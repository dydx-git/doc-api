<?php

namespace Controller;

use DateTime;
use statistics\AveragesCalculator;
use statistics\CalculationHelper;
use statistics\Comparator;
use statistics\CompilationsGenerator;
use utilities\WorkTimeCalculator;

class StatisticsController extends Controller
{
    private $clientMonthlyAverages;
    private $clientLastMonthDesigns;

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

    public function slowerClientsAction()
    {
        $this->setClientMonthlyAverages();
        $this->setClientsLastMonthDesigns();

        $stayingClients = array_intersect_key($this->clientLastMonthDesigns, $this->clientMonthlyAverages);

        foreach ($stayingClients as $key => $value) {
            $diff = $this->clientMonthlyAverages[$key]['value'] - $value['value'];
            $percentSlower = ($diff / $this->clientMonthlyAverages[$key]['value']) * 100;
            if ($percentSlower >= 40) {
                $stayingClients[$key]['value'] = round($percentSlower);
            } else {
                unset($stayingClients[$key]);
            }
        }

        return array_values($stayingClients);
    }

    public function departingClientsAction(int $id = 25)
    {
        $this->setClientMonthlyAverages();
        $this->setClientsLastMonthDesigns();
        $departingClients = array_diff_key(
            $this->clientMonthlyAverages,
            $this->clientLastMonthDesigns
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

    public function newClientsAction()
    {
        $this->setClientMonthlyAverages();
        $this->setClientsLastMonthDesigns();

        return array_values(array_diff_key($this->clientLastMonthDesigns, $this->clientMonthlyAverages));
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

    public function monthlyPendingAmountAction()
    {
        $generator = new CompilationsGenerator();
        return $generator->getMonthlyPendingAmount();
    }

    public function readAction()
    {
        // calling these four functions in a sequence
        // as they depend on the same data. So, instead of
        // calculating the same data for each request. It's better
        // to do calculation/db fetching once and send all the data
        // in one request to the front end. These are public methods
        // so they can be called individually as well
        echo json_encode([
            'new' => $this->newClientsAction(),
            'departing' => $this->departingClientsAction(),
            'slow' => $this->slowerClientsAction(),
            'top' => [
                'label' => array_column($this->topFiveClientsAction(), 'name'),
                'data' => array_column($this->topFiveClientsAction(), 'value'),
            ]
        ]);
    }

    public function repWithMostNewClientsAction()
    {
        $comparator = new Comparator();
        echo json_encode($comparator->getMostNewClientsByEmployeeLastMonth());
    }

    public function topFiveClientsAction()
    {
        $this->setClientsLastMonthDesigns();

        usort($this->clientLastMonthDesigns, function ($a, $b) {
            return $b['value'] <=> $a['value'];
        });

        return array_slice($this->clientLastMonthDesigns, 0, 5);
    }

    public function salesContributionByEmployeeAction()
    {
        $generator = new CompilationsGenerator();
        echo json_encode($generator->getSalesContribution());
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

    public function workingDaysAction($id = '') {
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

    private function setClientsLastMonthDesigns()
    {
        if ($this->clientLastMonthDesigns) {
            return;
        }
        $generator = new CompilationsGenerator();
        $this->clientLastMonthDesigns = $generator->getClientDesignsLastMonth();
    }

    private function setClientMonthlyAverages()
    {
        if ($this->clientMonthlyAverages) {
            return;
        }
        $avgCalculator = new AveragesCalculator();
        $this->clientMonthlyAverages = $avgCalculator->getClientDesigns();
    }
}
