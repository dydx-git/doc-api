<?php

class BasicAuth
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
}
