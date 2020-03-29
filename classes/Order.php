<?php

class Order
{
    protected $designs;

    public function __construct(array $designs)
    {
        $this->designs = $designs;
        $this->now = new DateTime();
    }

    public function bindOrdersToClients(array $clients, array $vendors)
    {
        $client_ids = array_column($clients, 'id');
        $vendor_ids = array_column($vendors, 'id');

        foreach ($this->designs as $design) {
            $job_added = new DateTime($design['date']);

            $time_elapsed = $this->now->diff($job_added);
            $time_elapsed = $time_elapsed->h + $time_elapsed->d * 24;

            if ($design['status'] == 1) {
                $design['serial'] -= 40;
            }

            $design['clientid'] = $clients[array_search($design['clientid'], $client_ids)]['name'];
            $design['vendorid'] = $vendors[array_search($design['vendorid'], $vendor_ids)]['name'];

            $design['stat'] = ($design['status'] == 0) ? 'pending' : 'completed';

            $rush = ($design['rush'] == 1) ? 'rush/' : '';

            $statusimg = 'img/' . $rush . $design['status'] . '.svg';

            $design['status'] = '<a class="btn-small z-depth-0 statusBtn" onclick="Status(' . $design['id'] . ')">';
            $design['status'] .= '<img src="' . $statusimg . '" onload="SVGInject(this)" alt="design-status"></a>';

            $result[] = $design;
        }

        return $result;
    }
}
