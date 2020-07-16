<?php

namespace models;

use DateTime;

class Invoice
{
    public static function getRawQueryAddition(int $clientid = null)
    {
        if (!is_null($clientid)) {
            return ' AND clientid = :clientid ';
        }

        return '';
    }

    public static function getRawParameters(int $clientid = null)
    {
        $previousMonth = new DateTime('-1 month');

        if (!is_null($clientid)) {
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
