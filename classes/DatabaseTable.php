<?php

class DatabaseTable
{
    protected $pdo;
    protected $table;
    protected $primaryKey;

    public function __construct(PDO $pdo, string $table, string $primaryKey)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
    }

    public function insert($fields, $should_replace = false)
    {
        $query = $should_replace ? 'REPLACE ' : 'INSERT ';

        $query .= 'INTO `'.$this->table.'` (';

        foreach ($fields as $key => $value) {
            $query .= '`'.$key.'`,';
        }

        $query = rtrim($query, ',');
        $query .= ') VALUES (';

        foreach ($fields as $key => $value) {
            $query .= ':'.$key.',';
        }

        $query = rtrim($query, ',');
        $query .= ')';
        $fields = $this->processDates($fields);
        $this->query($query, $fields);

        return $this->pdo->lastInsertId();
    }

    public function update($fields)
    {
        $query = ' UPDATE `'.$this->table.'` SET ';

        foreach ($fields as $key => $value) {
            $query .= '`'.$key.'` = :'.$key.',';
        }

        $query = rtrim($query, ',');
        $query .= ' WHERE `'.$this->primaryKey.'` = :primaryKey';
        $fields['primaryKey'] = $fields['id'];
        $fields = $this->processDates($fields);

        $this->query($query, $fields);
    }

    public function delete($id)
    {
        $parameters = [':id' => $id];
        $this->query('DELETE FROM `'.$this->table.'` WHERE `'.
            $this->primaryKey.'` = :id', $parameters);
    }

    public function read($fields, $whereOption = null, $sortOption = null)
    {
        $query = 'SELECT ';

        foreach ($fields as $field) {
            $query .= '`'.$field.'`,';
        }

        $query = rtrim($query, ',');
        $query .= ' FROM '.$this->table;

        $query = (!is_null($whereOption)) ? $this->where($query, $whereOption) : $query;

        $query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;

        $query = $this->query($query);

        return $this->fetchData($query);
    }

    public function findById($fields, $searchBy, $whereOption = null, $sortOption = null)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`'.$field.'`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM `'.$this->table;
        $value = array_values($searchBy)[0];
        if (!is_null($value)) {
            if (is_array($value)) {
                $values = array_unique($value);
                $values = implode(',', array_map('intval', $value));
            } else {
                if (!is_numeric($value)) {
                    $value = "'".$value."'";
                }
                $values = $value;
            }
            $query .= '` WHERE `'.array_keys($searchBy)[0].'` IN('.$values.')';
        } else {
            // a hack as the if condition consequently omits ` from the query string
            $query .= '`';
        }

        $query = (!is_null($whereOption)) ? $this->where($query, $whereOption) : $query;

        if (!empty(array_keys($searchBy)[1])) {
            return $query;
        }

        $query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;

        $query = $this->query($query);

        return $this->fetchData($query);
    }

    public function findByMultipleIds($fields, $searchBy, $whereOption = null, $sortOption = null) : array
    {       
        $query = $this->findById($fields, $searchBy, $whereOption, $sortOption);

        if (!is_null(array_values($searchBy)[1])) {
            $query .= ' AND `' . array_keys($searchBy)[1] . '` = ' . array_values($searchBy)[1];
        }

        $query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;

        $query = $this->query($query);

        return $this->fetchData($query);
    }

    public function status($id)
    {
        $parameters = [':id' => $id];
        $query = 'UPDATE '.$this->table.' SET `status` =';
        if ('invoice' == $this->table) {
            $query .= '
            CASE
                WHEN `status` = 0 THEN 1
                WHEN `status` = 1 THEN -1
                WHEN `status` = -1 THEN 0
            END';
        } else {
            $query .= 'IF(`status` = 1, 0, 1)';
        }
        $query .= ' WHERE `id` = :id';

        $this->query($query, $parameters);
    }

    public function findPending($fields, $whereOption = null)
    {
        $query = 'SELECT ';

        foreach ($fields as $field) {
            $query .= '`'.$field.'`,';
        }

        $query = rtrim($query, ',');
        $query .= ' FROM '.$this->table;

        $query .= ' WHERE `status` = 0';

        $query = (!is_null($whereOption)) ? $this->where($query, $whereOption) : $query;

        $query = $this->query($query, $fields);

        return $this->fetchData($query);
    }

    public function resetOrder()
    {
        $query = 'UPDATE '.$this->table.' SET `serial` = '.$this->primaryKey;
        $result = $this->query($query);
    }

    public function findDuplicate($now)
    {
        $query = 'SELECT `name`';
        $query = rtrim($query, ',');
        $query .= ' FROM '.$this->table;
        $query = $this->where($query, $now);
        $query .= ' AND `name` IN (SELECT `name` FROM '.$this->table
            .' GROUP BY `name` HAVING count(`name`)>1)';
        $query = $this->order($query, ['name']);

        $result = $this->query($query);

        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function nameFinder($keys_as_ids, $entity, $entity2 = null)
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
                $named_array[$entity_names[$key]]['value'] = $value;
            }
            $named_array[$entity_names[$key]]['id'] = $key;
        }

        return (!empty($keys_as_ids)) ? $named_array : 'No new data available';
    }

    protected function query($sql, $parameters = [])
    {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);

        return $query;
    }

    protected function processDates($fields)
    {
        foreach ($fields as $key => $value) {
            if ($value instanceof DateTime) {
                $fields[$key] = $value->format('Y-m-d H:i:s');
            }
        }

        return $fields;
    }

    protected function where($query, $whereOption)
    {
        $conditionalWord = (strpos($query, 'WHERE')) ? ' AND ' : ' WHERE ';

        if (!is_array($whereOption)) {
            $query .= $conditionalWord.'MONTH(`date`) = '.$whereOption->format('n').
            ' AND YEAR(`date`) = '.$whereOption->format('Y');
        } else {
            $query .= $conditionalWord."`date` BETWEEN '".$whereOption[0]->format('Y-m-d').
            "' AND date_add('".$whereOption[1]->format('Y-m-d')."', INTERVAL 1 DAY)";
        }

        return $query;
    }

    protected function order($query, $sortOption)
    {
        $query .= ' ORDER BY `'.$sortOption[0].'` ';
        $query .= (empty($sortOption[1])) ? ' ASC' : $sortOption[1];

        return $query;
    }

    protected function fetchData($query)
    {
        $query = $query->fetchAll(PDO::FETCH_ASSOC);

        return (!empty($query[0]) && empty($query[1])) ? $query[0] : $query;
    }
}
