<?php

namespace Writers;

use Medoo\Medoo;

class OrdersWriter extends Writer
{
    public function Write(array $designIds = []): bool
    {
        if (!$designIds) {
            return false;
        }
        return $this->database->update('design', ['ssc' => 1], ['id' => $designIds])->rowCount() !== 0 ? true : false;
    }
}
