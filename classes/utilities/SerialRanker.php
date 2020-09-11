<?php

namespace utilities;

use enums\OrderStatus;

class SerialRanker
{
    private int $lowestPendingDesignSerial;
    private int $maxOfSerials;
    private array $serialsWithStatus;

    public function __construct(array $serialsWithStatus)
    {
        $this->serialsWithStatus = $serialsWithStatus;
        $this->maxOfSerials = max($serialsWithStatus);
        $this->lowestPendingDesignSerial = $this->findLowestPendingDesignSerial();
        $this->offset = 10;
    }

    public function findLowestPendingDesignSerial()
    {
        $minNumber = $this->maxOfSerials;
        foreach ($this->serialsWithStatus as $designStatus => $currentSerial) {
            if (
                $currentSerial <= $minNumber
                && OrderStatus::PENDING()->getValue() == $designStatus) {
                $minNumber = $currentSerial;
            }
        }

        return $minNumber;
    }

    public function Rank(int $designStatus, int $currentSerial)
    {
        // place completed designs below the last pending design
        if (OrderStatus::DONE()->getValue() == $designStatus) {
            $currentSerial = $this->lowestPendingDesignSerial - $this->offset;
            ++$this->offset;
        }

        return $currentSerial;
    }
}
