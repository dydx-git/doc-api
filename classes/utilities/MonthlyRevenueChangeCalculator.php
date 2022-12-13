<?php

use Medoo\Medoo;

class MonthlyRevenueChangeCalculator
{
    private array $monthlyRevenueData;
    private Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
        $revenueData = $this->database->query(
            "SELECT DATE_FORMAT(date, '%m') AS month, ROUND(SUM(revenue) / count(id)) AS averageRevenue
            FROM revenue
            WHERE revenue > 500
            GROUP BY month"
        );

        foreach ($revenueData as $value) {
            $this->monthlyRevenueData[$value['month']] = $value['averageRevenue'];
        }
    }

    public function getPercentChange(DateTime $date1, DateTime $date2)
    {
        $date1Rev = $this->monthlyRevenueData[$date1->format('m')];
        $date2Rev = $this->monthlyRevenueData[$date2->format('m')];
        $result = ($date2Rev - $date1Rev) / $date1Rev;

        return $result * 100;
    }
}
