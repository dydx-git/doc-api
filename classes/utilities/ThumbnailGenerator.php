<?php

class ThumbnailGenerator
{
    var $allowableTypes = array(
        IMAGETYPE_GIF,
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG
    );

    private function imageCreateFromFile(string $filename, string $imageType)
    {

        switch ($imageType) {
            case IMAGETYPE_GIF:
                return imagecreatefromgif($filename);
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($filename);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($filename);
            default:
                return false;
        }
    }

    /**
     * Generates a thumbnail image using the file at $sourceFilename and either writing it
     * out to a new file or directly to the browser.
     *
     * @param string $sourceFilename Filename for the image to have thumbnail made from
     * @param integer $maxWidth The maxium width for the resulting thumbnail
     * @param integer $maxHeight The maxium height for the resulting thumbnail
     * @param string $targetFormatOrFilename Either a filename extension (gif|jpg|png) or the
     *   filename the resulting file should be written to. This is optional and if not specified
     *   will send a jpg to the browser.
     * @return boolean true if the image could be created, false if not
     */
    public function generate($sourceFilename, $maxWidth, $maxHeight, $targetFormatOrFilename)
    {
        try {
            if (class_exists('Imagick')) {
                $this->generateMagick($sourceFilename, $maxWidth, $maxHeight, $targetFormatOrFilename);
            } else {
                $this->generateNative($sourceFilename, $maxWidth, $maxHeight, $targetFormatOrFilename);
            }
        } catch (Throwable $th) {
            error_log("Could not preview " . $sourceFilename . " due to error: " . $th->getMessage());
            return false;
        }
        return true;
    }

    private function generateNative($sourceFilename, $maxWidth, $maxHeight, $targetFormatOrFilename)
    {
        $size = getimagesize($sourceFilename); // 0 = width, 1 = height, 2 = type

        // check to make sure source image is in allowable format
        if (!$size || !in_array($size[2], $this->allowableTypes)) {
            return false;
        }

        // work out the extension, what target filename should be and output function to call
        $pathinfo = pathinfo($targetFormatOrFilename);
        if ($pathinfo['basename'] == $pathinfo['filename']) {
            $extension = strtolower($targetFormatOrFilename);
            // set target to null so writes out to browser
            $targetFormatOrFilename = null;
        } else {
            $extension = strtolower($pathinfo['extension']);
        }

        switch ($extension) {
            case 'gif':
                $function = 'imagegif';
                break;
            case 'png':
                $function = 'imagepng';
                break;
            default:
                $function = 'imagejpeg';
                break;
        }

        // load the image and return false if didn't work
        $source = $this->imageCreateFromFile($sourceFilename, $size[2]);
        if (!$source) {
            return false;
        }

        // write out the appropriate HTTP headers if going to browser
        if ($targetFormatOrFilename == null) {
            if ($extension == 'jpg') {
                header("Content-Type: image/jpeg");
            } else {
                header("Content-Type: image/$extension");
            }
        }

        // if the source fits within the maximum then no need to resize
        if ($size[0] <= $maxWidth && $size[1] <= $maxHeight) {
            $function($source, $targetFormatOrFilename);
        } else {
            $ratioWidth = $maxWidth / $size[0];
            $ratioHeight = $maxHeight / $size[1];

            // use smallest ratio
            if ($ratioWidth < $ratioHeight) {
                $newWidth = $maxWidth;
                $newHeight = round($size[1] * $ratioWidth);
            } else {
                $newWidth = round($size[0] * $ratioHeight);
                $newHeight = $maxHeight;
            }

            $target = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $size[0], $size[1]);
            $function($target, $targetFormatOrFilename);
        }
    }

    private function generateMagick($sourceFilename, $maxWidth, $maxHeight, $targetFormatOrFilename)
    {
        $image = new Imagick();
        $image->readimage($sourceFilename);

        $pathinfo = pathinfo($targetFormatOrFilename);
        if (strtolower($pathinfo['extension']) == "psd") {
            $image->setIteratorIndex(0);
        }
        $dimensions = $image->getImageGeometry();
        $width = $dimensions['width'];
        $height = $dimensions['height'];

        if ($height > $width) {
            //Portrait
            if ($height > $maxHeight) {
                $image->thumbnailImage(0, $maxHeight);
            }
            $dimensions = $image->getImageGeometry();
            if ($dimensions['width'] > $maxWidth) {
                $image->thumbnailImage($maxWidth, 0);
            }
        } elseif ($height < $width) {
            //Landscape
            $image->thumbnailImage($maxWidth, 0);
        } else {
            //square
            $image->thumbnailImage($maxWidth, $maxHeight);
        }

        $image->writeImage($targetFormatOrFilename);
    }

    private function replace_extension($filename, $new_extension)
    {
        return substr($filename, 0, -strlen(pathinfo($filename, PATHINFO_EXTENSION))) . $new_extension;
    }
}
