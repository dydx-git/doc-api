<?php

class InvoiceTable extends DatabaseTable
{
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
