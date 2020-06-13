<?php

namespace utilities;

use enums\OrderStatus;

class SerialRanker
{
    private int $lowestPendingDesignSerial;

    public function __construct(int $maxOfSerials)
    {
        $this->lowestPendingDesignSerial = $maxOfSerials;
        $this->offset = 35;
    }

    public function Rank(int $designStatus, int $currentSerial)
    {
        // place completed designs below the last pending design
        if (OrderStatus::PENDING()->getValue() == $designStatus) {
            if ($currentSerial < $this->lowestPendingDesignSerial) {
                $this->lowestPendingDesignSerial = $currentSerial;
            }
        } else {
            $currentSerial = $this->lowestPendingDesignSerial - $this->offset;
            ++$this->offset;
        }

        return $currentSerial;
    }
}
