<?php

namespace utilities;

class SerialRanker 
{
    private int $maxOfSerials;
    private int $lowestPendingDesignSerial;

    public function __construct(int $maxOfSerials) {
        $this->maxOfSerials = $maxOfSerials;
        $this->lowestPendingDesignSerial = $maxOfSerials;
    }

    public function Rank(int $designStatus, int $currentSerial)
    {
        // place completed designs below the last pending design in array
        if ($designStatus == 0) { 
            if ($currentSerial < $this->lowestPendingDesignSerial) {
                $this->lowestPendingDesignSerial = $currentSerial;
            }
        } else {
            if ($this->lowestPendingDesignSerial != $this->maxOfSerials) {
                $currentSerial = $this->lowestPendingDesignSerial;
            }
        }

        return $currentSerial;
    }
}