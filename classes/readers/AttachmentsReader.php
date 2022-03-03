<?php

namespace Readers;

use SpellChecker;
use UploadHandler;

class AttachmentsReader extends Reader
{
    public function Read(string $folderName = null, array $attachmentNames = [], bool $thumbnailsOnly = false): array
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
        $speller = new SpellChecker();
        try {
            $filesUploadedToServer = array_diff(scandir($uploadDirectory), ['.', '..']);
            if ($thumbnailsOnly) {
                $filesUploadedToServer = array_filter($filesUploadedToServer, function ($attachmentName) {
                    return strpos($attachmentName, "_thumb_") !== false;
                });
            } else {
                $filesUploadedToServer = array_filter($filesUploadedToServer, function ($attachmentName) {
                    return strpos($attachmentName, "_thumb_") === false;
                });
            }
            $relevantFiles = count($attachmentNames) > 0 ? array_intersect($filesUploadedToServer, $attachmentNames) : $filesUploadedToServer;
            sort($relevantFiles);
            foreach ($relevantFiles as $index => $fileName) {
                if ($speller->getExtension($fileName) == '.txt') continue;

                $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
                $data[$index]['id'] = "id$index";
                $data[$index]['name'] = $thumbnailsOnly && substr_count($fileName, ".") > 1 ? pathinfo($fileName)['filename'] : $fileName;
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

    public function readAdditionalInfo(string $folderName): string
    {
        try {
            $uploadDirectory = __DIR__ . "/../../.tmp" . DIRECTORY_SEPARATOR . $folderName;
            $logsFileObject = new \SplFileObject($uploadDirectory . DIRECTORY_SEPARATOR . "logs.txt", "r");
            $preferredEmail = $logsFileObject->current();
            return $preferredEmail;
        } catch (\Throwable $th) {
            return "";
        }
    }
}
