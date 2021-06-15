<?php

namespace Controller;

use DateTime;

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

        $result = $result and $this->markDesignCompleted($post['designid']);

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

    private function markDesignCompleted($designId)
    {
        return $this->database->query(
            "UPDATE `design` SET `status` = 1 WHERE `id` = :id",
            [
                ':id' => $designId
            ]
        )->rowCount() !== 0 ? true : false;
    }
}
