<?php

class ClientTable extends DatabaseTable
{
    public function find_by_multiple_ids($fields, $searchBy, $whereOption = null, $sortOption = null)
    {
        $query = $this->find_by_id($fields, $searchBy, $whereOption, $sortOption);
        $query .= ' AND `' . array_keys($searchBy)[1] . $this->primaryKey . '` = ' . array_values($searchBy)[1];

        $query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;

        $query = $this->query($query);
        return $this->fetchData($query);
    }

}

/*
This is so fucked up.. I'm trying to get two different columns from two different tables
but my method is only using one.
 */
