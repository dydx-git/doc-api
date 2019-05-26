<?php

class InvoiceTable extends DatabaseTable
{
    public function status($id)
    {
        $parameters = [':id' => $id];
        $query = 'UPDATE '. $this->table .' SET `status` =
            CASE
                WHEN `status` = 0 THEN 1
                WHEN `status` = 1 THEN -1
                WHEN `status` = -1 THEN 0
            END
            WHERE `id` = :id';
        $this->query($query, $parameters);
    }

    public function find_pending($fields)
    {
        $query = 'SELECT ';

        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }

        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;

        $query .= ' WHERE `status` = 0';
        $query = $this->query($query, $fields);

        return $this->fetchData($query);
    }
}
