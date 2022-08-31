<?php

namespace Writers;

use auth\Login;

class EmailTemplatesWriter extends ContentWriter
{
    public function __construct()
    {
        parent::__construct("script");
    }
}
