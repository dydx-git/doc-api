<?php

use Readers\AttachmentsReader;

trait AttachmentPreviewAction
{
    public function PreviewAttachment(string $uuid, string $uploadDirectory = null)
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
