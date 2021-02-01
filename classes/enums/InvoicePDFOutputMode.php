<?php

namespace enums;

use MyCLabs\Enum\Enum;

/**
 * @method static self DOWNLOAD()
 * @method static self SEND()
 */
class InvoicePDFOutputMode extends Enum
{
    private const DOWNLOAD = 'D';
    private const SEND = 'S';
}
