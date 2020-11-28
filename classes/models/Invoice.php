<?php

namespace models;

use DateTime;

class Invoice
{
    public static function getRawQueryAddition(int $clientid = null)
    {
        if ($clientid) {
            return ' AND clientid = :clientid ';
        }

        return '';
    }

    public static function getRawParameters(int $clientid = null)
    {
        $previousMonth = new DateTime('-1 month');

        if ($clientid) {
            return [
                ':previousMonth' => $previousMonth->format('Ym'),
                ':clientid' => $clientid ?? '',
            ];
        }

        return [
            ':previousMonth' => $previousMonth->format('Ym'),
        ];
    }
}
