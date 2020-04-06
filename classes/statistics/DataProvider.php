<?php

namespace statistics;

use CRUDDriver;

class DataProvider
{
    protected array $vendors;
    protected array $clients;

    public function __construct() {
        $vendorsTable = new CRUDDriver('vendor', 'id');
        $clientsTable = new CRUDDriver('client', 'id');

        $this->vendors = $vendorsTable->read(['id', 'name']);
        $this->clients = $clientsTable->read([
            'id', 'name', 'email', 'employeeid', 
            'companyid', 'istcrequired', 'date_added'
        ]);
    }
}
