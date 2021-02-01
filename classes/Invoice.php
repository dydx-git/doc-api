<?php

class Invoice
{
    protected $invoices;
    protected $companies;
    protected $status;
    protected $paym;

    public function __construct(array $invoices)
    {
        $this->invoices = $invoices;
        $this->companies = [1 => 'iTec Designs', 2 => 'Buffalo Web Work',
            3 => 'Thread Tapes'];
        $this->status = [
            'DUE' => '#C70000',
            'PAID' => 'green',
            'LATE' => '#EF7010'];
        $this->paym = [
            'tc' => 'Not Available',
            'pp' => 'PayPal',
            'cc' => 'Credit Card',
            'ch' => 'Check'];
    }

    public function bindInvoicesToCollection(array $clients)
    {
        $client_ids = array_column($clients, 'id'); //throws empty if only one invoice is found

        foreach ($this->invoices as $collection) {
            $client_id = array_search($collection['clientid'], $client_ids);

            if (is_int($client_id)) {
                $client = $clients[$client_id];

                $collection['status'] = ($collection['status'] == -1) ? 2 : $collection['status'];
                $statusimg = array_keys($this->status)[$collection['status']];
                $statusclr = array_values($this->status)[$collection['status']];

                $collection['clientid'] = $client['name'];
                $collection['paym'] = $this->paym[$client['paym']];
                $collection['charges'] = $collection['awss'] - $collection['amount'];
                $collection['status'] = '<a class="btn btn-small"style="background-color: ' . $statusclr . '; border: none;"
                                            onclick="InvStatus(' . $collection['id'] . ')">
                                            ' . $statusimg . '
                                        </a>';

                $collection['company'] = $this->companies[$client['companyid']];

                $collections[] = $collection;
            }
        }

        return $collections;
    }
}
