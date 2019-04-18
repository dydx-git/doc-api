<?php

class OrdersTable extends DatabaseTable
{
    public function find_by_id($fields, $value, $searchBy = null, $sortOption = null)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }

        $query = rtrim($query, ',');

        $query .= ' FROM `' . $this->table;
        $query .= '` WHERE `' . $searchBy . $this->primaryKey . '` = :value';
        $parameters = [
            'value' => $value,
        ];
        $query = $this->order($query, $sortOption);

        $query = $this->query($query, $parameters);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
