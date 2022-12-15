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
            $result = $entitiesReader->read($name);

            echo json_encode($result);
            return true;
        }

        switch ($name) {
            case 'vendor':
                $vendorsReader = new VendorsReader();
                $result = $vendorsReader->read(true);
                echo json_encode($result);
                break;
            case 'client':
                $clientsReader = new ClientsReader();
                $result = $clientsReader->readForSelect();

                foreach ($result as $key => $value) {
                    if ($value['badge'] >= 2) {
                        $result[$key]['badge'] = '🚫';
                    } else {
                        unset($result[$key]['badge']);
                    }
                }

                echo json_encode($result);
                break;

            default:
                # code...
                break;
        }
    }
}
