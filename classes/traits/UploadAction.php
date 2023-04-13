<?php

trait UploadAction
{
    public function Upload(string $uploadDirectory)
    {
        $uploader = new UploadHandler($uploadDirectory);
        $uploader->sizeLimit = 26214400; // 25MB
        $result = false;
        $method = $_SERVER["REQUEST_METHOD"];
        if ($method == "POST") {
            $result = $uploader->handleUpload();
            if ($_POST['partIndex'] === $_POST['totalParts'] && $_POST['totalParts'] > 1) {
                $result = $uploader->combineChunks();
            }

            $result["uploadName"] = $uploader->getUploadName();
        }
        echo json_encode($result);
    }
}
