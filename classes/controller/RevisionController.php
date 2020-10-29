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
            'date' => (new DateTime())->format('Y-m-d'),
            'designid' => $post['designid']
        ])->rowCount() !== 0 ? true : false;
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

        $this->database->update('revision', [
            'description' => $post['desc']
        ], [
            'id' => $post['id']
        ]);
    }
}
