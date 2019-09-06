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

    public function name_finder($keys_as_ids, $entity, $entity2 = null)
    {
        if (isset($entity2)) {
            $sales_rep = array_column($entity, 'employeeid', 'id');
            $sales_rep_name = array_column($entity2, 'name', 'id');
        }
        $entity_names = array_column($entity, 'name', 'id');

        $named_array = [];
        foreach ($keys_as_ids as $key => $value) {
            if (isset($entity2)) {
                $named_array[$entity_names[$key]]['rep'] = $sales_rep_name[$sales_rep[$key]];
                $named_array[$entity_names[$key]]['value'] = $value;
            } else {
                $named_array[$entity_names[$key]] = $value;
            }
        }

        return (!empty($keys_as_ids)) ? $named_array : 'No new data available';
    }

}
