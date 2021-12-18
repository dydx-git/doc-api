<?php

namespace Controller;

use Readers\ClientsReader;
use Readers\EntitiesReader;
use Readers\VendorsReader;

class EntityController extends Controller
{
    public function readAction($name = '', $includeDetails = false)
    {
        if (!$includeDetails) {
            $entitiesReader = new EntitiesReader();
            $result = $entitiesReader->Read($name);
    
            echo json_encode($result);
            return true;
        }

        switch ($name) {
            case 'vendor':
                $vendorsReader = new VendorsReader();
                $result = $vendorsReader->Read(true);
                echo json_encode($result);
                break;
            case 'client':
                $clientsReader = new ClientsReader();
                $result = $clientsReader->readMinimal();
                echo json_encode($result);
                break;
            
            default:
                # code...
                break;
        }
    }
}
