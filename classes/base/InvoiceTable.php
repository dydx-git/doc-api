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
}
