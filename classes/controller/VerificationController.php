<?php

namespace Controller;

use Readers\OrdersReader;
use utilities\WorkTimeCalculator;
use wataridori\SFS\SimpleFuzzySearch;

class VerificationController extends Controller
{
    public function readAction(): bool
    {
        $post = json_decode(file_get_contents('php://input'), true);
        $items = preg_split('/\r\n|\r|\n/', $post['content']);
        if (!$items) {
            http_response_code(400);
            echo json_encode("no items submitted");
            return false;
        }
        $reader = new OrdersReader();
        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth(0 - $post['monthAgo']);
        $designsThisMonth = $reader->readSelectedColumnsWithinARangeOfASpecificEntity([
            'design.id(id)',
            'design.name(design(name))',
            'date',
            'clientid'
        ], 'vendor', (int)$post['vendorid'], $dateRange);

        $fuzzy = new SimpleFuzzySearch($designsThisMonth, ['name']);
        $i = 0;

        foreach ($items as $item) {
            if (strlen(trim($item)) <= 2) {
                continue;
            }
            $results = $fuzzy->search($item);
            if (!$results) {
                $results[] = [['name' => 'Not found']];
            }
            $j = 0;
            foreach ($results as $result) {
                if ($j == 3) {
                    continue;
                }
                $data[$i]['vendor'] = $item;
                $data[$i]['docname'] = $result[0]['name'];
                $i++;
                $j++;
            }
        }

        echo json_encode($data);
        return true;
    }
}
