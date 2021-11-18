<?php

namespace Readers;

use UploadHandler;
use utilities\WorkTimeCalculator;

class AttachmentsReader extends Reader
{
    public function Read(string $folderName = null, array $attachmentNames = []): array
    {
        if (!$folderName) {
            return [];
        }
        $data = [];
        $uploadDirectory = __DIR__ . "/../../.tmp" . DIRECTORY_SEPARATOR . $folderName;
        if (!file_exists($uploadDirectory)) {
            http_response_code(404);
            echo json_encode("Attachments not found");
            return $data;
        }
        try {
            $filesUploadedToServer = array_diff(scandir($uploadDirectory), ['.', '..']);
            $relevantFiles = count($attachmentNames) > 0 ? array_intersect($filesUploadedToServer, $attachmentNames) : $filesUploadedToServer;
            sort($relevantFiles);
            foreach ($relevantFiles as $index => $fileName) {
                $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
                $data[$index]['id'] = "id$index";
                $data[$index]['name'] = $fileName;
                $data[$index]['size'] = filesize($filePath);
                $data[$index]['type'] = mime_content_type($filePath);
                $data[$index]['content'] = UploadHandler::getSrcData(file_get_contents($filePath));
            }
        } catch (\Throwable $th) {
            http_response_code(404);
            echo json_encode("Attachments not found");
        }
        return $data;
    }
}
