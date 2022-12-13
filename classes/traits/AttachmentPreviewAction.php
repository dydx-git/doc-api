<?php

namespace Traits;

use Readers\AttachmentsReader;

trait AttachmentPreviewAction
{
    public function previewAttachment(string $uuid, string $uploadDirectory = null)
    {
        $reader = new AttachmentsReader();
        if ($uploadDirectory) {
            $reader->uploadDirectory = $uploadDirectory;
        }

        $attachments = $reader->read($uuid, [], true);
        echo json_encode($attachments);

        return true;
    }
}
