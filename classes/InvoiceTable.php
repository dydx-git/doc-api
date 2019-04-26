<?php

class InvoiceTable extends DatabaseTable
{
    public function find_pending()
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
