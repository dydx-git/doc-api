<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self DONE()
 * @method static self PENDING()
 * @method static self RUSH()
 * @method static self NOTRUSH()
 */
class OrderStatus extends Enum
{
    private const DONE = 1;
    private const PENDING = 0;
    private const RUSH = 1;
    private const SUPERRUSH = 2;
    private const NOTRUSH = 0;
}
