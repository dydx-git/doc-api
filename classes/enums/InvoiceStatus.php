<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self PAID()
 * @method static self PENDING()
 * @method static self LATE()
 */
class InvoiceStatus extends Enum
{
    private const PAID = 1;
    private const PENDING = 0;
    private const LATE = -1;
}
