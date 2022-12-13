<?php

use Medoo\Medoo;

class CurrencyCalculator
{
    protected Medoo $database;

    public function __construct()
    {
        $this->database = new Medoo([
            'pdo' => DatabaseConnector::getPdo(),
            'database_type' => 'mysql',
        ]);
    }

    public function getUsdtoPkrRate(DateTime $date)
    {
        $rate = $this->database->select('usd_rate', 'rate', [
            'month' => $date->format('Ym')
        ]);
        if (!$rate) {
            return 0;
        }
        return reset($rate);
    }

    public function convertUsdToPkr(float $amount, DateTime $date = null): float
    {
        $date ??= new DateTime();
        $rate = $this->getUsdtoPkrRate($date);
        return $amount * $rate;
    }
}
