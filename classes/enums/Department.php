<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self DIGITIZING()
 * @method static self VECTOR()
 * @method static self PATCHES()
 * @method static self THREAD()
 */
class Department extends Enum
{
    private const DIGITIZING = 1;
    private const VECTOR = 2;
    private const PATCHES = 3;
}
