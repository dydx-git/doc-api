<?php

namespace Controller;

use statistics\AveragesCalculator;
use statistics\Comparator;

class StatisticsController extends Controller
{
    public function mostNewClientsAction()
    {
        $comparator = new Comparator();
        echo json_encode($comparator->getMostNewClientsByEmployeeLastMonth());
    }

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

    public function readAction()
    {
        $post = file_get_contents('php://input');
    }
}
