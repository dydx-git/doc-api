<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self ALIKHAN()
 * @method static self BWW()
 * @method static self ITEC()
 * @method static self THREAD()
 */
class OrderApprovalStatus extends Enum
{
    private const DECLINE = 0;
    private const RESET = null;
}
