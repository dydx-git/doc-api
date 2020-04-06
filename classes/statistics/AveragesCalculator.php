<?php

namespace statistics;

use DatabaseOperations\QueryExecuter;
use DateTime;

class AveragesCalculator extends DataProvider
{
    public function __construct()
    {
        parent::__construct();
        $this->now = new DateTime();
        $this->executer = new QueryExecuter();
    }

    public function getDesignPrice(): float
    {
        $query = 'SELECT AVG(`price`) as avgPrice FROM `design`';
        $query = $this->executer->query($query);
        $result = $this->executer->fetchData($query);

        return round($result['avgPrice'], 2);
    }

    public function getVendorDesigns(): array
    {
        $query = "select `vendorid`, count(`id`)/"
                . "TIMESTAMPDIFF(MONTH, '2018-05-01', DATE_FORMAT(NOW() ,'%Y-%m-01'))"
                .' as `avgDesigns` from design WHERE ';

        $leftChestQuery = $query.'`price` < 15  GROUP BY `vendorid`';
        $leftChestQuery = $this->executer->query($leftChestQuery);
        $leftChestResult = $this->executer->fetchData($leftChestQuery);
        
        $fullbackQuery = $query.'`price` >= 15  GROUP BY `vendorid`';
        $fullbackQuery = $this->executer->query($fullbackQuery);
        $fullbackResult = $this->executer->fetchData($fullbackQuery);

        $fullbackResult = $this->doubleCount($fullbackResult);
        
        $totalAvgDesigns = $this->sumLeftChestAndFullback(
            $leftChestResult, $fullbackResult
        );
        
        $totalAvgDesigns = $this->removeUnnecessaryMembers(
            $totalAvgDesigns, [
                'Ali Sufyan', 
                'Shehryar (Babu)',
                'Salman Qureshi'
            ]
        );

        return $totalAvgDesigns;
    }

    private function sumLeftChestAndFullback(array $leftChests, array $fullbacks): array
    {
        $leftChestsByIds = array_column($leftChests, 'avgDesigns', 'vendorid');
        $fullbacksByIds = array_column($fullbacks, 'avgDesigns', 'vendorid');

        foreach ($leftChestsByIds as $key => $value) {
            $result[$key]['id'] = $key;
            $result[$key]['avgDesigns'] = $value + $fullbacksByIds[$key];
        }

        return $result;
    }

    private function removeUnnecessaryMembers(array $arrayData, array $memberNames): array
    {
        $vendorsByIds = array_column($this->vendors, 'name', 'id');
        
        foreach ($arrayData as $data) {   
            if (in_array(
                $vendorsByIds[$data['id']], $memberNames)) {
                continue;
            }
            $result[] = $data;
        }

        return array_filter($result);
    }

    private function doubleCount(array $arrayData): array
    {
        foreach ($arrayData as $key => $value) {
            $arrayData[$key]['avgDesigns'] = $value['avgDesigns'] * 2;
        }

        return $arrayData;
    }
}
