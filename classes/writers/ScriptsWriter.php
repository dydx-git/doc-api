<?php

namespace Writers;

use auth\Login;
use Medoo\Medoo;

class ScriptsWriter extends ContentWriter
{
    public function __construct()
    {
        parent::__construct("script");
    }
}
