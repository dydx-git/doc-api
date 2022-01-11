<?php

namespace Controller;

use DateTime;
use Writers\OrdersWriter;

class RevisionController extends Controller
{
    public function createAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        $result = $this->database->insert('revision', [
            'description' => $post['desc'],
            'date' => (new DateTime())->format('Y-m-d H:i:s'),
            'designid' => $post['designid']
        ])->rowCount() !== 0 ? true : false;


        $writer = new OrdersWriter();
        $result and $writer->markDesignComplete($post['designid']);
        $result and $writer->resetDesignSuggestionBit($post['designid']);

        $result ? http_response_code(201) : http_response_code(500);
        echo json_encode($result);
    }

    public function readAction($id = '')
    {
        $revisions = $this->database->select(
            'revision',
            [
                'id',
                'description(desc)',
                'date'
            ],
            [
                'designid' => $id
            ]
        );

        echo json_encode($revisions);
    }

    public function updateAction()
    {
        $post = json_decode(file_get_contents('php://input'), true);

        if (!trim($post['desc'])) {
            return $this->delete($post['id']);
        }

        $this->database->update('revision', [
            'description' => $post['desc']
        ], [
            'id' => $post['id']
        ]);
    }

    private function delete(int $id)
    {
        $this->database->delete('revision', [
            'id' => $id
        ]);
    }

    public function markRevisionCompleteAction($designId)
    {
        return $this->database->query(
            "UPDATE `revision` SET `status` = 1 WHERE `designid` = :id ORDER BY id DESC LIMIT 1",
            [
                ':id' => $designId
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
