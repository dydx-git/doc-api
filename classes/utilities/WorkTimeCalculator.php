<?php

namespace utilities;

use DateTime;
use Exception;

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

    public static function getPreviousMonth(): DateTime
    {
        $now = new DateTime();
        if ($now->format('d') >= 27) {
            return new DateTime();
        }
        return new DateTime('-1 month');
    }

    public static function getStartAndEndDateForWeek(int $weekAgo = 1): array
    {
        $weekAgo -= 1;
        $date = new DateTime("-$weekAgo weeks");
        $day = $date->format('N');
        $current = (int)$day + 7;
        $daysToSunday = 7 - $current;
        $daysFromMonday = $current - 1;
        $sunday = (new DateTime('@' . $date->getTimestamp()))->modify("{$daysToSunday} Days");
        $monday = (new DateTime('@' . $date->getTimestamp()))->modify("- {$daysFromMonday} Days");

        return ['baseTime' => $monday, 'endTime' => $sunday];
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

    //function that calculates the holidays for any given year
    public static function getFederalHolidaysForYear($year)
    {
        $NY = self::getObservedDate(date('m/d/Y', strtotime("1/1/$year"))); //new years day

        $MLK = self::getObservedDate(date('m/d/Y', strtotime("third monday of january $year")));  //martin luther king day

        $PD = self::getObservedDate(date('m/d/Y', strtotime("third monday of february $year"))); //presidents day

        $MDay = self::getObservedDate(date('m/d/Y', strtotime("last monday of May $year"))); //memorial day

        $IDay = self::getObservedDate(date('m/d/Y', strtotime("7/4/$year")));  // independence day

        $LD = self::getObservedDate(date('m/d/Y', strtotime("first monday of september $year"))); //labor day

        $ColD = self::getObservedDate(date('m/d/Y', strtotime("second monday of october $year"))); //columbus day

        $VD = self::getObservedDate(date('m/d/Y', strtotime("11/11/$year"))); //veterans day

        $TG = self::getObservedDate(date('m/d/Y', strtotime("last thursday of november $year"))); // thanksgiving

        $CD = self::getObservedDate(date('m/d/Y', strtotime("12/25/$year")));  //christmas day

        $nonWorkingDays = array();

        array_push($nonWorkingDays, $NY, $MLK, $PD, $MDay, $IDay, $LD, $ColD, $VD, $TG, $CD);

        return $nonWorkingDays;
    }

    private static function getYearsInBetween(DateTime $startDate, DateTime $endDate)
    {
        $result = [];
        for ($currentYear = (int) $startDate->format('Y'); $currentYear <= (int) $endDate->format('Y'); $currentYear++) {
            $result[] = $currentYear;
        }
        return $result;
    }

    public static function getWorkingDays(DateTime $startDate, DateTime $endDate)
    {
        // do strtotime calculations just once

        if ($startDate > $endDate) {
            throw new Exception("startDate is greater than endDate", 1);
            return false;
        }
        $yearsInBetween = self::getYearsInBetween($startDate, $endDate);
        $holidays = [];
        foreach ($yearsInBetween as $year) {
            $holidays = array_merge(self::getFederalHolidaysForYear($year), $holidays);
        }

        $startDate = $startDate->getTimestamp();
        $endDate = $endDate->getTimestamp();

        //The total number of days between the two dates. We compute the no. of seconds and divide it to 60*60*24
        //We add one to inlude both dates in the interval.
        $days = ($endDate - $startDate) / 86400 + 1;

        $no_full_weeks = floor($days / 7);
        $no_remaining_days = fmod($days, 7);

        //It will return 1 if it's Monday,.. ,7 for Sunday
        $the_first_day_of_week = date("N", $startDate);
        $the_last_day_of_week = date("N", $endDate);

        //---->The two can be equal in leap years when february has 29 days, the equal sign is added here
        //In the first case the whole interval is within a week, in the second case the interval falls in two weeks.
        if ($the_first_day_of_week <= $the_last_day_of_week) {
            if ($the_first_day_of_week <= 6 && 6 <= $the_last_day_of_week) {
                $no_remaining_days--;
            }
            if ($the_first_day_of_week <= 7 && 7 <= $the_last_day_of_week) {
                $no_remaining_days--;
            }
        } else {
            // (edit by Tokes to fix an edge case where the start day was a Sunday
            // and the end day was NOT a Saturday)

            // the day of the week for start is later than the day of the week for end
            if ($the_first_day_of_week == 7) {
                // if the start date is a Sunday, then we definitely subtract 1 day
                $no_remaining_days--;

                if ($the_last_day_of_week == 6) {
                    // if the end date is a Saturday, then we subtract another day
                    $no_remaining_days--;
                }
            } else {
                // the start date was a Saturday (or earlier), and the end date was (Mon..Fri)
                // so we skip an entire weekend and subtract 2 days
                $no_remaining_days -= 2;
            }
        }

        //The no. of business days is: (number of weeks between the two dates) * (5 working days) + the remainder
        //---->february in none leap years gave a remainder of 0 but still calculated weekends between first and last day, this is one way to fix it
        $workingDays = $no_full_weeks * 5;
        if ($no_remaining_days > 0) {
            $workingDays += $no_remaining_days;
        }

        //We subtract the holidays
        foreach ($holidays as $holiday) {
            $time_stamp = strtotime($holiday);
            //If the holiday doesn't fall in weekend
            if ($startDate <= $time_stamp && $time_stamp <= $endDate && date("N", $time_stamp) != 6 && date("N", $time_stamp) != 7) {
                $workingDays--;
            }
        }

        return $workingDays;
    }


    //function that checks if a holiday lands on saturday/sunday and so we can move them to a friday/monday respectively
    private static function getObservedDate($holidayDate)
    {

        $dayofweek = date("w", strtotime($holidayDate));

        if ($dayofweek == 6) {
            $holidayDate = date('m/d/Y', strtotime("$holidayDate - 1 days")); //saturday moves to friday
        } elseif ($dayofweek == 0) {
            $holidayDate = date('m/d/Y', strtotime("$holidayDate + 1 days"));  //sunday moves monday
        }

        return $holidayDate;
    }
}
