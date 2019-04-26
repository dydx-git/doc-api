<?php

class OrdersTable extends DatabaseTable
{
    public function reset_order()
    {
        $query = 'UPDATE ' . $this->table . ' SET `serial` = ' . $this->primaryKey;
        $result = $this->query($query);
    }

    public function status($id)
    {
        $parameters = [':id' => $id];
        $this->query('UPDATE `design` SET `status` = 
            IF(`status` = 1, 0, 1) 
            WHERE `id` = :id', $parameters);
    }

    public function findDuplicate($now)
    {
        $query = 'SELECT `name`';
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        $query = parent::where($query, $now);
        $query .= ' AND `name` IN (SELECT `name` FROM ' . $this->table 
                . ' GROUP BY `name` HAVING count(`name`)>1)';
        $query = parent::order($query, ['name']);

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
}
