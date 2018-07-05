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

    public function findAll($fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' ORDER BY ' . $this->primaryKey . ' DESC LIMIT 400';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllByAll($fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' ORDER BY ' . $this->primaryKey;

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function findAllByAlphabet($fields) 
    {
    	$query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' ORDER BY name LIMIT 400';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
    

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

    /*
     * Delete Record
     *
     * @param $user_id
     *
    public function Delete($user_id)
    {
    $query = $this->db->prepare("DELETE FROM users WHERE id = :id");
    $query->bindParam("id", $user_id, PDO::PARAM_STR);
    $query->execute();
    }
     */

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

    public function findById($value, $fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= 'FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = :value';
        $parameters = [
            'value' => $value,
        ];
        $query = $this->query($query, $parameters);

        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function findAllById($client_id, $fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE clientid =' . $client_id;

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllByIdDate($client_id, $now, $fields)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE clientid =' . $client_id;
        $query .= ' AND MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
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

    public function findDuplicate() {
        $query = 'SELECT `name`';
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table . ' WHERE `name` IN (SELECT `name` FROM ' . $this->table . ' GROUP BY `name` HAVING count(`name`)>1) ORDER BY `name`';
        // $query .= ' FROM ' . $this->table . ' WHERE YEAR(`date`) = ' . date('Y', strtotime($now));
        // $query .= ' GROUP BY `name` having count(*) >= 2';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
}
