<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self EXCEPTME()
 * @method static self ONLYME()
 * @method static self EVERYONE()
 */
class UserEmailProcessMode extends Enum
{
    private const EXCEPTME = 0;
    private const ONLYME = 1;
    private const EVERYONE = 2;
}
