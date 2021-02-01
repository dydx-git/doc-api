<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self BWW()
 * @method static self ITEC()
 * @method static self THREAD()
 */
class Company extends Enum
{
    private const BWW = 2;
    private const ITEC = 1;
    private const THREAD = 3;
}
