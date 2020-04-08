<?php

use DatabaseOperations\QueryExecuter;

class CRUDDriver
{
    /* The CRUD Driver isn't sufficient/powerful enough
    so a migration towards a proper ORM should be started */

    protected $table;
    protected $primaryKey;
    protected $fields;

    public function __construct(string $table, string $primaryKey)
    {
        $this->table = $table;
        $this->primaryKey = $primaryKey;
        $this->fields = [
            ':baseDate' => null,
            ':headDate' => null,
            ':monthNumber' => null,
            ':yearNumber' => null,
        ];
        $this->executer = new QueryExecuter();
    }

    public function insert($fields, bool $should_replace = false)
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
        $fields = $this->executer->processDates($fields);
        $this->executer->query($query, $fields);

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
        $fields = $this->executer->processDates($fields);

        $this->executer->query($query, $fields);
    }

    public function delete($id)
    {
        $parameters = [':id' => $id];
        $this->executer->query('DELETE FROM `'.$this->table.'` WHERE `'.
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

        $query = (!is_null($whereOption)) ? $this->executer->where($query, $whereOption) : $query;

        $query = (!is_null($sortOption)) ? $this->executer->order($query, $sortOption) : $query;

        $query = $this->executer->query($query);

        return $this->executer->fetchData($query);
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

        $query = (!is_null($whereOption)) ? $this->executer->where($query, $whereOption) : $query;

        $query = $this->executer->query($query, $fields);

        return $this->executer->fetchData($query);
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

        $query = (!is_null($whereOption)) ? $this->executer->where($query, $whereOption) : $query;

        if (!empty(array_keys($searchBy)[1])) {
            return $query;
        }

        $query = (!is_null($sortOption)) ? $this->executer->order($query, $sortOption) : $query;

        $query = $this->executer->query($query);

        return $this->executer->fetchData($query);
    }

    public function findByMultipleIds($fields, $searchBy, $whereOption = null, $sortOption = null): array
    {
        $query = $this->findById($fields, $searchBy, $whereOption, $sortOption);

        if (!is_null(array_values($searchBy)[1])) {
            $query .= ' AND `'.array_keys($searchBy)[1].'` = '.array_values($searchBy)[1];
        }

        $query = (!is_null($sortOption)) ? $this->executer->order($query, $sortOption) : $query;

        $query = $this->executer->query($query);

        return $this->executer->fetchData($query);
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

        $this->executer->query($query, $parameters);
    }

    public function resetOrder()
    {
        $query = 'UPDATE '.$this->table.' SET `serial` = '.$this->primaryKey;
        $result = $this->executer->query($query);
    }

    public function findDuplicate()
    {
        $now = new DateTime();

        $query = 'SELECT `name`';
        $query = rtrim($query, ',');
        $query .= ' FROM '.$this->table;
        $query = $this->executer->where($query, $now);
        $query .= ' AND `name` IN (SELECT `name` FROM '.$this->table
            .' GROUP BY `name` HAVING count(`name`)>1)';
        $query = $this->executer->order($query, ['name']);

        $result = $this->executer->query($query);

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
}
