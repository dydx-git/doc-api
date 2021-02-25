<?php

namespace utilities;

use DateTime;

class WorkTimeCalculator
{
    public static function getDayStartTime()
    {
        $now = new DateTime();
        $startTime = new DateTime();
        $startTime->setTime(6, 00);

        if ($now->format('H') < 3) {
            $startTime->setTime(00, 00);
        }

        return $startTime;
    }

    public static function getDayEndTime()
    {
        $now = new DateTime();
        $endTime = new DateTime('+1 day');
        $endTime->setTime(5, 59);

        if ($now->format('H') < 6) {
            $endTime->modify('-1 day');
        }

        return $endTime;
    }

    public static function getStartAndEndDateForMonth(string $monthFromNow = '-1', $monthThresholdDate = 5)
    {
        $now = new DateTime();
        if ($now->format('d') > $monthThresholdDate) {
            if ($monthFromNow == -1) {
                $monthFromNow = 'this';
            } else {
                $monthFromNow++;
            }
        }
        $baseTime = new DateTime("first day of {$monthFromNow} month");
        $endTime = new DateTime("last day of {$monthFromNow} month");

        return ['baseTime' => $baseTime, 'endTime' => $endTime];
    }
}
