<?php

namespace Controller;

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

        $dateRange = WorkTimeCalculator::getStartAndEndDateForMonth(0 - $post['monthAgo']);
        $designsThisMonth = $this->database->select(
            'design',
            [
                '[>]client' => ['clientid' => 'id'],
                "[>]vendor" => ["design.vendorid" => 'id']
            ],
            [
                'design.id(id)',
                'design.name(design(name))',
                'date',
                'clientid'
            ],
            [
                'date[<>]' => [
                    $dateRange['baseTime']->format('Y-m-d H:i:s'),
                    $dateRange['endTime']->format('Y-m-d H:i:s')
                ],
                "vendorid" => (int)$post['vendorid']
            ]
        );

        $fuzzy = new SimpleFuzzySearch($designsThisMonth, ['name']);
        $outerLoopCounter = 0;
        $data = [];
        foreach ($items as $item) {
            if (strlen(trim($item)) <= 2) {
                continue;
            }
            $results = $fuzzy->search($item);
            if (!$results) {
                $results[] = [['name' => 'Not found']];
            }
            $innerLoopCounter = 0;
            foreach ($results as $result) {
                if ($innerLoopCounter == 3) {
                    continue;
                }
                $data[$outerLoopCounter]['vendor'] = $item;
                $data[$outerLoopCounter]['docname'] = $result[0]['name'];
                $outerLoopCounter++;
                $innerLoopCounter++;
            }
        }

        echo json_encode($data);
        return true;
    }
}
