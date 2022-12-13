<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self DAYS()
 * @method static self WEEKS()
 * @method static self MONTHS()
 */
class Interval extends Enum
{
    private const DAYS = 'd';
    private const WEEKS = 'w';
    private const MONTHS = 'm';
}

/**
 * @method static self MONDAY()
 * @method static self TUESDAY()
 * @method static self WEDNESDAY()
 * @method static self THURSDAY()
 * @method static self FRIDAY()
 */
class Weekday extends Enum
{
    private const MONDAY = 1;
    private const TUESDAY = 2;
    private const WEDNESDAY = 3;
    private const THURSDAY = 4;
    private const FRIDAY = 5;
}


/**
 * @method static self MORNING()
 * @method static self AFTERNOON()
 * @method static self EVENING()
 */
class PartsOfDay extends Enum
{
    private const MORNING = 'm';
    private const AFTERNOON = 'a';
    private const EVENING = 'e';
}
