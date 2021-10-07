<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self SENT()
 * @method static self NOTSENT()
 * @method static self SENDINGDISABLED()
 */
class OrderSendStatus extends Enum
{
    private const SENT = 1;
    private const NOTSENT = 0;
    private const SENDINGDISABLED = -1;
}
