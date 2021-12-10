<?php

namespace Controller;

use Readers\EntitiesReader;
use Readers\VendorsReader;

class EntityController extends Controller
{
    public function readAction($id = '', $idparent = '', $event = '')
    {
        if ($id == 'vendor') {
            $vendorsReader = new VendorsReader();
            $result = $vendorsReader->Read(includePendingItemsCount: true);
            echo json_encode($result);
            return true;
        }

        $entitiesReader = new EntitiesReader();
        $result = $entitiesReader->Read($id);

        echo json_encode($result);
    }
}
