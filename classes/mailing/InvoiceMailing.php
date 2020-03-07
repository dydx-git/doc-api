<?php

class InvoiceMailing
{
    protected $clients;
    protected $invoices;

    public function __construct(array $clients, array $invoices)
    {
        $this->clients = $clients;
        $this->invoices = $invoices;
    }

    public function get_invoicing_clients()
    {
        $invoices = array_column($this->invoices, 'id', 'clientid');
        $invoices_status = array_column($this->invoices, 'status', 'clientid');

        foreach ($this->clients as $client) {
            if (!array_key_exists($client['id'], $invoices))
                continue;

            $invoice_status = $invoices_status[$client['id']];

            if ($invoice_status != '0') // we'll be skipping invoices that are paid (i.e  non-zero) 
                continue;

            $invoicing_clients[$client['id']]['invoiceid'] = $invoices[$client['id']];
            $invoicing_clients[$client['id']]['name'] = $client['name'];
            $invoicing_clients[$client['id']]['email'] = $this->get_invoicing_email($client['email']);
            $invoicing_clients[$client['id']]['companyid'] = $client['companyid'];
            $invoicing_clients[$client['id']]['paym'] = $client['paym'];
        }

        return $invoicing_clients;
    }

    private function get_relevant_invoicing_clients()
    {

    }

    public function is_month_correct()
    {
        $previous_month = new DateTime('-1 month');
        foreach ($this->invoices as $invoice) {
            $invoice_date = new DateTime($invoice['date']);
            if ($invoice_date->format('m') == $previous_month->format('m')) {
                return true;
            } else {
                return false;
            }
        }
    }

    private function get_invoicing_email(string $email)
    {   // Here, I'm assuming that we want to send invoices
        // to all contacts. We'll put the emails inside 
        // paranthesis for when we want to exclude an email

        $invoicing_email = explode('/', $email);
        foreach ($invoicing_email as $key => $value) {
            $invoicing_email[$key] = preg_replace("/\([^)]+\)/","",$value); // implements exclusion rule
        }
        return array_filter($invoicing_email);
    }
}