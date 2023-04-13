<?php

namespace Readers;

use SpellChecker;
use SplFileObject;
use Throwable;
use UploadHandler;

class AttachmentsReader extends Reader
{
    public string $uploadDirectory = __DIR__ . "/../../.tmp";

    public function ReadForward(string $folderName, array $attachmentNames = []): array
    {
        $data = [];
        $uploadDirectory = $this->uploadDirectory . DIRECTORY_SEPARATOR . $folderName;
        $subDirs = glob($uploadDirectory . '/*', GLOB_ONLYDIR);
        if (!$subDirs) {
            $subDirs = [$folderName];
        }

        foreach ($subDirs as $dir) {
            $pathArray = explode("/", $dir);
            $uuid = end($pathArray);
            $data[$uuid] = $this->read($folderName . DIRECTORY_SEPARATOR . $uuid, $attachmentNames);
        }

        return $data;
    }



    public function read(string $folderName = null, array $attachmentNames = [], bool $thumbnailsOnly = false): array
    {
        $data = [];
        $uploadDirectory = $this->uploadDirectory . ($folderName ? DIRECTORY_SEPARATOR . $folderName : "");
        if (!file_exists($uploadDirectory)) {
            return $data;
        }
        $speller = new SpellChecker();

        $uuid = "id";
        $folderPathArray = explode(DIRECTORY_SEPARATOR, $folderName);
        if (count($folderPathArray) > 1) {
            $uuid = end($folderPathArray);
        }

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
                if ($speller->getExtension($fileName) == 'txt') {
                    continue;
                }

                $filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
                $data[$index]['id'] = "$uuid~$index";
                $data[$index]['name'] = $thumbnailsOnly && substr_count($fileName, ".") > 1 ? pathinfo($fileName)['filename'] : $fileName;
                $data[$index]['size'] = filesize($filePath);
                $data[$index]['type'] = mime_content_type($filePath);
                $data[$index]['content'] = UploadHandler::getSrcData(file_get_contents($filePath));
            }
        } catch (Throwable $th) {
            http_response_code(404);
            echo json_encode("Attachments not found");
        }
        return $data;
    }

    public function getUniqueFileNames(array $fileNames): array
    {
        $uniqueFileNames = [];
        $i = 1;
        foreach ($fileNames as $fileName) {
            $fileNameParts = explode(".", $fileName);
            $extension = array_pop($fileNameParts);
            $fileName = implode(".", $fileNameParts);
            $uniqueFileName = $fileName;
            while (array_count_values($fileNames)[$uniqueFileName . "." . $extension] > 1) {
                $uniqueFileName = $fileName . "($i)";
                $i++;
            }
            $uniqueFileNames[] = $uniqueFileName . "." . $extension;
        }

        return $uniqueFileNames;
    }

    public function readAdditionalInfo(string $folderName): string
    {
        try {
            $uploadDirectory = $this->uploadDirectory . DIRECTORY_SEPARATOR . $folderName;
            $logsFileObject = new SplFileObject($uploadDirectory . DIRECTORY_SEPARATOR . "logs.txt", "r");
            $preferredEmail = $logsFileObject->current();
            return $preferredEmail;
        } catch (Throwable $th) {
            return "";
        }
    }
}
