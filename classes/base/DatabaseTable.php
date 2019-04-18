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

    protected function order($query, $sortOption = null)
    {
        if (isset($sortOption)) {
            if (strpos($query, 'WHERE')) {
                $conditionalWord = ' AND ';
            } else {
                $conditionalWord = ' WHERE ';
            }
            if (!is_array($sortOption)) {
                $query .= $conditionalWord . 'MONTH(`date`) = ' . $sortOption->format('n') .
                ' AND YEAR(`date`) = ' . $sortOption->format('Y');
            } else {
                foreach ($sortOption as $key => $value) {
                    if ($value instanceof DateTime) {
                        $query .= $conditionalWord . "`date` BETWEEN '" . $sortOption[0]->format('Y-m-d') .
                        "' AND date_add('" . $sortOption[1]->format('Y-m-d') . "', INTERVAL 1 DAY)";
                    } else {
                        $query .= ' ORDER BY `' . $sortOption[0] . '` ' . $sortOption[1];

                    }
                    break;
                }
            }
        }

        return $query;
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
        $fields['primaryKey'] = $fields['id'];
        $fields = $this->processDates($fields);

        $this->query($query, $fields);
    }

    public function delete($id)
    {
        $parameters = [':id' => $id];
        $this->query('DELETE FROM `' . $this->table . '` WHERE `' .
            $this->primaryKey . '` = :id', $parameters);
    }

    public function read($fields, $sortOption = null)
    {
        $query = 'SELECT ';

        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }

        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;

        $query = $this->order($query, $sortOption);

        // return $query;

        $result = $this->query($query);

        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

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
