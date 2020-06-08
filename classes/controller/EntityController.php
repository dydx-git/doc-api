<?php

namespace Controller;

use enums\Company;
use Readers\EntitiesReader;

class EntityController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        $entitiesReader = new EntitiesReader;
        $result = $entitiesReader->Read($id);

        echo json_encode($result);
    }
}
