<?php

class Statistics
{
    protected $evaluation_time;

    public function __construct(DateTime $evaluation_time)
    {
        $this->evaluation_time = $evaluation_time;
    }

    public function get_monthly_revenue($revenue)
    {
        $revenueDates = array_unique(array_column($revenue, 'date'));
        $numberOfRevenueMonths = count($revenueDates);

        foreach ($revenueDates as $key => $date) {
            $revenueByMonth[] = array_keys(
                array_combine(
                    array_keys($revenue),
                    array_column($revenue, 'date')
                ),
                $date
            );
        }

        foreach ($revenueByMonth as $key => $value) {
            $sumOfMonthlyRevenue = 0;
            for ($i = 0; $i < 3; $i++) {
                $sumOfMonthlyRevenue += $revenue[
                    $revenueByMonth[$key][$i]]['revenue'];
            }
            $totalRevenueByMonth[$revenueDates[$key * 3]]['revenue'] = $sumOfMonthlyRevenue;
        }

        return $totalRevenueByMonth;
    }

    public function get_last_revenue($revenue)
    {
        $revenue = array_reverse($revenue);

        for ($i = 0; $i < 3; $i++) {
            $lastRevenue[] = $revenue[$i];
        }

        for ($i = 3; $i < 6; $i++) {
            $before_lastRevenue[] = $revenue[$i];
        }

        $lastRevenue = array_column($lastRevenue, 'revenue', 'companyid');
        $before_lastRevenue = array_column($before_lastRevenue, 'revenue', 'companyid');

        return [$before_lastRevenue, $lastRevenue];
    }

    public function get_first_revenue_date($revenue)
    {
        function date_sort($date1, $date2)
        {
            return strtotime($date1) - strtotime($date2);
        }

        $revenue_dates = array_column($revenue, 'date');
        usort($revenue_dates, "date_sort");

        return $revenue_dates[0];
    }

    protected function relevant_designs($designs, $base_time = null, $head_time = null)
    {
        $now = new DateTime();

        $base_time = (!is_null($base_time)) ? $base_time : $this->evaluation_time;
        $head_time = (!is_null($head_time)) ? $head_time : $now;

        foreach ($designs as $design) {
            $design['date'] = new DateTime($design['date']);

            if ($design['date'] >= $base_time
                 & $design['date'] <= $head_time) {
                $relevant_designs[] = $design;
            }
        }

        return $relevant_designs;
    }

    public function get_todays_jobs($designs)
    {
        $base_time = new DateTime('-1 day');
        $relevant_designs = null;

        foreach ($designs as $design) {
            $design['date'] = new DateTime($design['date']);

            if ($design['date']->format('Y-m-d')
                == $base_time->format('Y-m-d')) {
                $relevant_designs[] = $design;
            }
        }

        return (!is_null($relevant_designs)) ? count($relevant_designs) : 0;
    }

    public function weekly_design_average($designs)
    {
        $now = new DateTime();
        
        $evaluation_time = new DateTime('-4 months');

        $evaluation_period = $evaluation_time->diff($now);

        $designs = $this->relevant_designs($designs, $evaluation_time);

        $numberOfDesigns = count($designs);

        $averageDesignPerWeek = round(
            $numberOfDesigns / ($evaluation_period->days / 7)
        );

        return $averageDesignPerWeek;
    }

    public function average_design_price($designs)
    {
        $now = new DateTime();

        $designs = $this->relevant_designs($designs);

        $numberOfDesigns = count($designs);

        $averageDesignPrice = round(array_sum(
            array_column($designs, 'price')
        ) / $numberOfDesigns);

        return $averageDesignPrice;
    }

    public function average_vendor_jobs($designs, $vendors)
    {
        $now = new DateTime();

        $evaluation_period = $this->evaluation_time->diff($now);

        $designs = $this->relevant_designs($designs);

        foreach ($designs as $key => $value) {
            if (stripos(
                $designs[$key]['name'],
                'fullback'
            ) || $designs[$key]['price'] >= 15) {
                //separates fullback and higher cost designs from usual ones
                $complicatedDesigns[] = $designs[$key]['vendorid'];
            } else {
                $simpleDesigns[] = $designs[$key]['vendorid'];
            }
        }

        foreach (array_count_values($complicatedDesigns) as $key => $value) {
            $effectiveComplicatedDesigns[$key] = $value * 2;
        }

        unset($vendors[0]);

        foreach ($vendors as $key => $value) {
            $vendorDesignsPerMonth[$key]['name'] = $vendors[$key]['name'];
            $vendorDesignsPerMonth[$key]['designs'] =
                round(($effectiveComplicatedDesigns[$vendors[$key]['id']]
                 + array_count_values($simpleDesigns)[$vendors[$key]['id']])
                / ($evaluation_period->days / 30));
        }

        return $vendorDesignsPerMonth;
    }

    public function compare_weekly($designs)
    {
        $now = new DateTime();

        $last_week_count = 0;
        $previous_week_count = 0;

        if ($now->format('D') == 'Mon') {
            $last_week = new DateTime('-1 week');
            $previous_week = new DateTime('-2 week');
        } elseif ($now->format('D') == 'Fri' || $now->format('D') == 'Sat') {
            $last_week = new DateTime();
            $previous_week = new DateTime('-1 week');
        } else {
            return 'The current week is being recorded. Check back on Mondays and Fridays';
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

        return $weekly_gain;
    }

    public function jobs_contribution($designs, $clients, $employees, $assess_month)
    {
        $now = new DateTime($assess_month);

        foreach ($designs as $key => $value) {
            $designs[$key]['date'] = new DateTime($designs[$key]['date']);

            if ($designs[$key]['date']->format('m Y') == $now->format('m Y')) {
                $effective_clients[] = $designs[$key]['clientid'];
            }
        }

        if (!empty($effective_clients)) {
            $effective_clients = array_filter(array_count_values($effective_clients));

            foreach ($employees as $key => $value) {
                $employees[$key]['jobs'] = 0;
                $employees[$key]['month'] = $now;
            }

            foreach ($effective_clients as $key => $value) {
                $employee_key = $clients[
                    array_search(
                        $key,
                        array_column(
                            $clients,
                            'id'
                        )
                    )]['employeeid'];
                $employees[$employee_key - 1]['jobs'] += $effective_clients[$key];
            }

            unset($employees[4]);
            return array_filter($employees);
        } else {
            return null;
        }
    }

    public function client_average($designs, $clients)
    {
        $previous_month = new DateTime('-1 month');

        $designs = $this->relevant_designs($designs, null, $previous_month);

        $designs_by_clients = array_count_values(array_column($designs, 'clientid'));
        $client_dates = array_filter(array_column($clients, 'date_added', 'id'));
        $client_dates = array_intersect_key($client_dates, $designs_by_clients);
        $designs_by_clients = array_intersect_key($designs_by_clients, $client_dates);

        foreach ($designs_by_clients as $key => $value) {
            $join_date = new DateTime($client_dates[$key]);
            $time_since = $join_date->diff($previous_month);
            $months_since = ($time_since->d/30.417)+$time_since->m;
            if ($months_since != 0) {
                $designs_by_clients[$key] = round($value/$months_since);
            } else {
                unset($designs_by_clients[$key]);
            }
        }

        return array_filter($designs_by_clients);
    }

    public function client_monthly_jobs($designs, $clients, $option = null)
    {
        $now = new DateTime();
        $previous_month = new DateTime();
        $head_time = null;

        $previous_month = is_null($option) ? $previous_month->modify('-1 month')
                        : $previous_month->modify('-' . $previous_month->format('d')+1 . ' days');

        if ($now->format('d') < 8 && !is_null($option)) {
            $previous_month->modify('-1 month');
            $head_time = $now->modify('-' . $now->format('d') . ' days');
        }

        $relevant_designs = $this->relevant_designs($designs, $previous_month, $head_time);

        $designs_by_clients = array_count_values(array_column($relevant_designs, 'clientid'));

        return $designs_by_clients;
    }

    public function get_monthly_pending($collection_pending)
    {
        foreach ($collection_pending as $collection) {
            $date = new DateTime($collection['date']);
            $pending_by_date[$date->format("Y-m-02")]['awss'][] = $collection['amount'];
            $pending_by_date[$date->format("Y-m-02")]['date'] = $collection['date'];
        }

        foreach ($pending_by_date as $key => $value) {
            $pending_by_month[$key]['pending'] = array_sum($pending_by_date[$key]['awss']);
        }

        return $pending_by_month;
    }
}
