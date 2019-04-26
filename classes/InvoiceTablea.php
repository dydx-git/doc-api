<?php

class Invoice
{
    private $pdo;
    private $table;
    private $primaryKey;

    public function __construct(PDO $pdo, string $table, string $primaryKey)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
    }

    private function query($sql, $parameters = [])
    {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);
        return $query;
    }

    public function getInvoice($fields, $now, $option = null)
    {
        $query = 'SELECT * FROM `' . $this->table . '` WHERE `';
        $query .= key($fields) . '` = ' . $fields[key($fields)];
        $query .= ' AND MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));
        $query .= ' ORDER BY `' . $this->primaryKey . '`';
        $result = $this->query($query);
        if ($option == 'id' || $option == null) {
            return $result->fetchColumn();
        } else if ($option == 'detail') {
            return $result->fetchAll(PDO::FETCH_ASSOC);
        }
    }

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
                $fields[$key] = $value->format('Y-m-d');
            }
        }

        return $fields;
    }

    public function allCollection($fields, $option = null)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        if ($option == null) {
            $query .= ' ORDER BY ' . $this->primaryKey . ' DESC';
        } else if ($option == 'revenue') {
            $query .= ' ORDER BY ' . $this->primaryKey . ' ASC LIMIT 30';
        }

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAll($fields, $now)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        $query .= ' WHERE MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));
        $query .= ' ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPending($fields)
    {

        $now = new DateTime();
        $now = $now->format('Y-m-d');
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        $query .= ' WHERE `status` = 0 AND MONTH(`date`) != ' . date('n', strtotime($now));
        $query .= ' ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function status($id)
    {
        $parameters = [':id' => $id];
        $query = 'UPDATE `invoice` SET `status` =
            CASE
                WHEN `status` = 0 THEN 1
                WHEN `status` = 1 THEN -1
                WHEN `status` = 1 THEN 0
            END
            WHERE `id` = :id';
        $this->query($query, $parameters);
    }
}
