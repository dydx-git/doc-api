<?php

namespace Writers;

use enums\OrderStatus;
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

    public function resetDesignSuggestionBit($designId)
    {
        return $this->database->query(
            "UPDATE `design` SET `ssc` = 0 WHERE `id` = :id",
            [
                ':id' => $designId
            ]
        )->rowCount() !== 0 ? true : false;
    }

    public function markDesignComplete($designId)
    {
        return $this->database->update(
            'design',
            [
                'status' => OrderStatus::DONE()->getValue()
            ],
            [
                'id' => $designId
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
