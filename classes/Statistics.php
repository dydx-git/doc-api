<?php

class Statistics
{
    public function get_monthly_revenue($revenue) 
    {
        $revenueDates = array_unique(array_column($revenue, 'date'));
        $numberOfRevenueMonths = count($revenueDates);

        foreach ($revenueDates as $key => $date) {
            $revenueByMonth[] = array_keys(
                array_combine(array_keys($revenue),
                    array_column($revenue, 'date')), $date);
        }

        foreach ($revenueByMonth as $key => $value) {
            $sumOfMonthlyRevenue = 0;
            for ($i = 0; $i < 3; $i++) {
                $sumOfMonthlyRevenue += $revenue[
                    $revenueByMonth[$key][$i]]['revenue'];
            }
            $totalRevenueByMonth[$key]['revenue'] = $sumOfMonthlyRevenue;
            $totalRevenueByMonth[$key]['date'] = $revenueDates[$key * 3];
        }

        return $totalRevenueByMonth;
    }

    public function get_last_revenue($revenue)
    {
        for ($i=0; $i < 3; $i++) { 
            $lastRevenue[] = $revenue[$i];
        }

        return $lastRevenue;
    }

    public function get_averages($designs, $effectiveDesigns, $vendors, $firstTime, $evaluation_time)
    {
        $now = new DateTime();

        $timePassedSinceStart = $firstTime->diff($now);
        $evaluation_period = $firstTime->diff($evaluation_time);

        $numberOfDesigns = count($designs);

        $averageDesignPrice = round(array_sum(
            array_column($designs, 'price')) / $numberOfDesigns);

        $averageDesignPerWeek = round(
            $numberOfDesigns / ($timePassedSinceStart->days / 7));

        foreach ($effectiveDesigns as $key => $value) {
            if (stripos($effectiveDesigns[$key]['name'],
                'fullback') || $effectiveDesigns[$key]['price'] >= 15) {
                //separates fullback and higher cost designs from usual ones
                $complicatedDesigns[] = $effectiveDesigns[$key]['vendorid'];

            } else {
                $simpleDesigns[] = $effectiveDesigns[$key]['vendorid'];
            }
        }

        foreach (array_count_values($complicatedDesigns) as $key => $value) {
            $effectiveComplicatedDesigns[$key] = $value * 2;
        }

        unset($vendors[0], $vendors[5]);

        foreach ($vendors as $key => $value) {
            $vendorDesignsPerMonth[$vendors[$key]['name']] =
                round(($effectiveComplicatedDesigns[$vendors[$key]['id']]
                 + array_count_values($simpleDesigns)[$vendors[$key]['id']])
                / ($evaluation_period->days / 30));
        }

        $averages['price'] = $averageDesignPrice;
        $averages['weekly'] = $averageDesignPerWeek;
        $averages['vendors'] = $vendorDesignsPerMonth;
        $averages['vendors']['month'] = 'From ' . $firstTime->format('M Y') . ' to ' . $evaluation_time->format('M Y');

        return $averages;
    }

    public function compare_weekly($designs)
    {
        $now = new DateTime('+1 Day');

        $last_week_count = 0;
        $previous_week_count = 0;

        if ($now->format('D') == 'Mon') {

            $last_week = new DateTime('-1 week');
            $previous_week = new DateTime('-2 week');

        } elseif ($now->format('D') == 'Fri') {

            $last_week = new DateTime();
            $previous_week = new DateTime('-1 week');
        } else {
            return 'The current week is being recorded. Check back on Mondays or Fridays';
        }

        foreach ($designs as $design) {
            $design['date'] = new DateTime($design['date']);
            if ($design['date']->format('W Y') == $last_week->format('W Y')) {
                $last_week_count += 1;
            } elseif ($design['date']->format('W Y') == $previous_week->format('W Y')) {
                $previous_week_count += 1;
            }
        }

        $weekly_gain = $last_week_count - $previous_week_count;
        $weekly_statement = abs($weekly_gain);
        $weekly_statement .= ($weekly_gain < 0) ? " less " : " more ";

        return $weekly_statement;
    }

    public function sales_contribution($designs, $clients, $employees, $evaluation_period) 
    {
        $now = new DateTime($evaluation_period);

        foreach ($designs as $key => $value) {
            $designs[$key]['date'] = new DateTime($designs[$key]['date']);
            if ($designs[$key]['date']->format('m Y') == $now->format('m Y')) {
                $effective_clients[] = $designs[$key]['clientid'];
            }
        }

        $effective_clients = array_count_values($effective_clients);

        foreach ($employees as $key => $value) {
            $employees[$key]['monthly'] = 0;
        }

        foreach ($effective_clients as $key => $value) {
            $employee_key = $clients[
                array_search(
                    $key, array_column(
                        $clients, 'id'))]['employeeid'];
            $employees[$employee_key-1]['monthly'] += $effective_clients[$key];
        }

        return $employees;
    }
}
