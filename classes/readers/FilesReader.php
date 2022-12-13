<?php

namespace Readers;

use auth\Login;
use DateTime;
use Exception;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class FilesReader extends Reader
{
    public string $readDirectory;

    public function __construct(string $dir)
    {
        $this->readDirectory = $dir;
    }

    public function read(): array
    {
        throw new Exception("Not implemented", 1);

        return [];
    }

    public function getCsvFilePath(DateTime $dateTime)
    {
        $auth = new Login();
        $employeeId = $auth->getCurrentEmployeeId();
        $date = $dateTime->format('Y-m');

        $partialFilePath = "$this->readDirectory/$date/$employeeId.csv";
        $partialFinalFilePath = "$this->readDirectory/$date/$employeeId-final.csv";
        $filePath = __DIR__ . $partialFilePath;
        $finalFilePath = __DIR__ . $partialFinalFilePath;

        if (!file_exists($filePath)) {
            echo json_encode([]);
            return false;
        }

        return [
            'partial' => $partialFilePath,
            'finalPartial' => file_exists($finalFilePath) ? $partialFinalFilePath : false
        ];
    }

    public function ReadAllFilesInDirectory(string $ext = ''): array
    {
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->readDirectory));
        $files = [];

        foreach ($rii as $file) {
            if ($file->isDir()) {
                continue;
            }

            if ($ext) {
                if (pathinfo($file->getPathname(), PATHINFO_EXTENSION) == $ext) {
                    $files[] = $file->getPathname();
                }
            } else {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
