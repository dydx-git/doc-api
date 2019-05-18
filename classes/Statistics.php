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

    public function relevant_designs($designs) 
    {
        $now = new DateTime();

        foreach ($designs as $design) {
            $design['date'] = new DateTime($design['date']);

            if ($design['date'] >= $this->evaluation_time
                 & $design['date'] <= $now) {
                
                $relevant_designs[] = $design;
            }
        }

        return $relevant_designs;
    }

    public function weekly_design_averge($designs)
    {
        $now = new DateTime();
        
        $evaluation_period = $this->evaluation_time->diff($now);

        $designs = $this->relevant_designs($designs);

        $numberOfDesigns = count($designs);

        $averageDesignPerWeek = round(
            $numberOfDesigns / ($evaluation_period->days / 7));

        return $averageDesignPerWeek;

    }

    public function average_design_price($designs)
    {
        $now = new DateTime();
        
        $designs = $this->relevant_designs($designs);

        $numberOfDesigns = count($designs);

        $averageDesignPrice = round(array_sum(
            array_column($designs, 'price')) / $numberOfDesigns);

        return $averageDesignPrice;
    }

    public function average_vendor_jobs($designs, $vendors)
    {
        $now = new DateTime();

        $evaluation_period = $this->evaluation_time->diff($now);

        $designs = $this->relevant_designs($designs);

        foreach ($designs as $key => $value) {
            if (stripos($designs[$key]['name'],
                'fullback') || $designs[$key]['price'] >= 15) {
                //separates fullback and higher cost designs from usual ones
                $complicatedDesigns[] = $designs[$key]['vendorid'];

            } else {
                $simpleDesigns[] = $designs[$key]['vendorid'];
            }
        }

        foreach (array_count_values($complicatedDesigns) as $key => $value) {
            $effectiveComplicatedDesigns[$key] = $value * 1;
        }

        unset($vendors[0], $vendors[5]);

        foreach ($vendors as $key => $value) {
            $vendorDesignsPerMonth[$vendors[$key]['name']] =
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

    public function jobs_contribution($designs, $clients, $employees, $evaluation_period) 
    {
        $now = new DateTime($evaluation_period);

        foreach ($designs as $key => $value) {
            $designs[$key]['date'] = new DateTime($designs[$key]['date']);
            
            if ($designs[$key]['date']->format('m Y') == $now->format('m Y')) {
                $effective_clients[] = $designs[$key]['clientid'];
            }
        }

        $effective_clients = array_count_values($effective_clients);

        return $effective_clients;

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

        $employees = array_column($employees, 'monthly', 'name');
        return array_filter($employees);
    }

    public function client_average($designs, $clients) 
    {
        $previous_month = new DateTime('-2 months');

        $time_since = $this->evaluation_time->diff($previous_month);

        $designs = $this->relevant_designs($designs);

        $designs_by_clients = array_count_values(array_column($designs, 'clientid'));

        foreach ($designs_by_clients as $key => $value) {
            $designs_by_clients[$key] = $value/($time_since->days / 30);
        }

        return $designs_by_clients;
    }

    public function client_monthly_jobs($designs, $clients)
    {
        $now = new DateTime('-1 month');

        foreach ($designs as $design) {
            $design['date'] = new DateTime($design['date']);

            if ($design['date']->format('Y-m') == $now->format('Y-m')){
                $relevant_designs[] = $design;
            }
        }

        $designs_by_clients = array_count_values(array_column($relevant_designs, 'clientid'));

        return $designs_by_clients;
    }
}
