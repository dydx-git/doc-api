<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self FORWARD()
 * @method static self BACKWARD()
 */
class OrderSendDirection extends Enum
{
    private const FORWARD = 0;
    private const BACKWARD = 1;
}
