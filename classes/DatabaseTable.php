<?php

class CRUD
{
    private $pdo; //Private fields defined to give access
    private $table; //to all functions in this class
    private $primaryKey;

    /*Construct function that make sures only correct parameters
    go into the class instance*/
    public function __construct(PDO $pdo, string $table, string $primaryKey)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
    }

    /*Using query function to avoid typing repeated PDO functions*/
    private function query($sql, $parameters = [])
    {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);
        return $query;
    }

    /*An updated insert function to replace Create($params) on ln 54*/
    public function insert($fields)
    {
        $query = 'INSERT INTO `' . $this->table . '` (';

        foreach ($fields as $key => $value) {
            $query .= '`' . $key . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ') VALUES (';

        foreach ($fields as $key => $value) {
            $query .= ':' . $key . ',';
        }
        $query = rtrim($query, ',');
        $query .= ')';
        $fields = $this->processDates($fields);
        $this->query($query, $fields);
        return $this->pdo->lastInsertId();
    }

    public function findAll($fields, $option = null, $value = null)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        //Sorting Options
        if ($option == 'limit'){
            $query .= ' ORDER BY ' . $this->primaryKey . ' DESC LIMIT 400';
        } else if ($option == 'alphabet'){
            $query .=  ' ORDER BY name';
        } else {
            $query .=  ' ORDER BY ' . $this->primaryKey . ' DESC';
        }
        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($value = null, $fields, $client_id = null, $time = null)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM `' . $this->table;
        if (isset($value)){
            $query .= '` WHERE `' . $this->primaryKey . '` = :value';
            $parameters = [
            'value' => $value,
            ];
            $query = $this->query($query, $parameters);
            return $query->fetch(PDO::FETCH_ASSOC);
        } else if (isset($client_id)){
            $query .= '` WHERE `clientid` = :client_id';
            if (isset($time)){
                $query .= ' AND MONTH(`date`) = ' . date('n', strtotime($time)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($time));
            }
            $parameters = [
            'client_id' => $client_id,
            ];
            $query = $this->query($query, $parameters);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // public function findAllByIdDate($client_id, $now, $fields)
    // {
    //     $query = 'SELECT ';
    //     foreach ($fields as $field) {
    //         $query .= '`' . $field . '`,';
    //     }
    //     $query = rtrim($query, ',');
    //     $query .= ' FROM ' . $this->table . ' WHERE clientid =' . $client_id;
    //     $query .= ' AND MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));

    //     $result = $this->query($query);
    //     return $result->fetchAll(PDO::FETCH_ASSOC);
    // }

    public function status($id)
    {
        $parameters = [':id' => $id];
        $this->query('UPDATE `design` SET `status` = IF(`status` = 1, 0, 1) WHERE `id` = :id', $parameters);
    }

    /*An updated delete function that replaces Delete() at ln 101*/
    public function delete($id)
    {
        $parameters = [':id' => $id];
        $this->query('DELETE FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = :id', $parameters);
    }

    public function update($fields)
    {
        $query = ' UPDATE `' . $this->table . '` SET ';

        foreach ($fields as $key => $value) {
            $query .= '`' . $key . '` = :' . $key . ',';
        }
        $query = rtrim($query, ',');
        $query .= ' WHERE `' . $this->primaryKey . '` = :primaryKey';

        //Set the :primaryKey variable
        $fields['primaryKey'] = $fields['id'];
        $fields = $this->processDates($fields);

        $this->query($query, $fields);
        //header('location: index.php');
    }

    private function processDates($fields)
    {
        foreach ($fields as $key => $value) {
            if ($value instanceof DateTime) {
                $fields[$key] = $value->format('Y-m-d H:i:s');
            }
        }

        return $fields;
    }

    public function findByCompany($value, $company_id, $fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= 'FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = :value';
        $query .= ' AND `companyid` = :company_id';
        $parameters = [
            'value' => $value,
            'company_id' => $company_id
        ];
        $result = $this->query($query, $parameters);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllByStatus($fields) {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE `status` = 0 ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findLastDate($client_id) {

        $query = 'SELECT `date`';
        $query .= ' FROM ' . $this->table . ' WHERE clientid =' . $client_id;
        $query .= ' ORDER BY `id` DESC LIMIT 1';

        $result = $this->query($query);
        return $result->fetchColumn();
    }

    public function findAllByRegular($fields) {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE `regular` = 1 ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findDuplicate($now) {
        $query = 'SELECT `name`';
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now)) .' AND `name` IN (SELECT `name` FROM ' . $this->table . ' GROUP BY `name` HAVING count(`name`)>1) ORDER BY `name`';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
}
