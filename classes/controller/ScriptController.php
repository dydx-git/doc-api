<?php

namespace Controller;

use Readers\ScriptsReader;

class ScriptController extends Controller
{
    public function readAction($id = 0)
    {
        $reader = new ScriptsReader();
        return $id == 0 ? $reader->readMasterContent() : $reader->readUserContent();
    }
}
