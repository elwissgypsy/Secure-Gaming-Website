<?php

namespace App\Service;

use Exception;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PictureService
{
    private $params;

    // Supported image formats
    private const SUPPORTED_FORMATS = ['image/png', 'image/jpeg', 'image/webp'];

    public function __construct(ParameterBagInterface $params)
    {
        $this->params = $params;
    }

    /**
     * Add a picture by resizing and saving it.
     *
     * @param UploadedFile $picture
     * @param string|null $folder
     * @param int|null $width
     * @param int|null $height
     * @return string
     * @throws Exception
     */
    public function add(UploadedFile $picture, ?string $folder = '', ?int $width = 250, ?int $height = 250): string
    {
        // Validate and generate a new name for the image
        $fichier = md5(uniqid(rand(), true)) . '.webp';

        // Get image information
        $pictureInfos = getimagesize($picture->getPathname());

        if ($pictureInfos === false || !in_array($pictureInfos['mime'], self::SUPPORTED_FORMATS)) {
            throw new Exception('Unsupported or invalid picture format');
        }

        // Log the file path and MIME type for debugging
        error_log("Picture path: " . $picture->getPathname());
        error_log("Picture MIME type: " . $pictureInfos['mime']);

        // Create the source image based on MIME type
        $pictureSource = match ($pictureInfos['mime']) {
            'image/png' => imagecreatefrompng($picture->getPathname()),
            'image/jpeg' => imagecreatefromjpeg($picture->getPathname()),
            'image/webp' => imagecreatefromwebp($picture->getPathname()),
            default => throw new Exception('Unsupported picture format'),
        };

        // Calculate cropping dimensions
        [$srcX, $srcY, $squareSize] = $this->calculateCropDimensions($pictureInfos[0], $pictureInfos[1]);

        // Resize and crop the image
        $resizedPicture = imagecreatetruecolor($width, $height);
        imagecopyresampled(
            $resizedPicture,
            $pictureSource,
            0,
            0,
            $srcX,
            $srcY,
            $width,
            $height,
            $squareSize,
            $squareSize
        );

        // Determine the file save path
        $path = rtrim($this->params->get('images_directory'), '/') . '/' . ltrim($folder, '/');

        // Create directories if not existing
        $this->createDirectories($path);

        // Save the resized image and move the original file
        $miniPath = "$path/mini/{$width}x{$height}-$fichier";
        imagewebp($resizedPicture, $miniPath);
        $picture->move($path, $fichier);

        // Free memory
        imagedestroy($pictureSource);
        imagedestroy($resizedPicture);

        return $fichier;
    }

    /**
     * Delete a picture and its resized version.
     *
     * @param string $fichier
     * @param string|null $folder
     * @param int|null $width
     * @param int|null $height
     * @return bool
     */
    public function delete(string $fichier, ?string $folder = '', ?int $width = 250, ?int $height = 250): bool
    {
        if ($fichier === 'default.webp') {
            return false;
        }

        $path = rtrim($this->params->get('images_directory'), '/') . '/' . ltrim($folder, '/');
        $miniPath = "$path/mini/{$width}x{$height}-$fichier";
        $originalPath = "$path/$fichier";

        $success = false;

        if (file_exists($miniPath)) {
            unlink($miniPath);
            $success = true;
        }

        if (file_exists($originalPath)) {
            unlink($originalPath);
            $success = true;
        }

        return $success;
    }

    /**
     * Calculate crop dimensions for a square crop.
     *
     * @param int $imageWidth
     * @param int $imageHeight
     * @return array
     */
    private function calculateCropDimensions(int $imageWidth, int $imageHeight): array
    {
        if ($imageWidth > $imageHeight) {
            $squareSize = $imageHeight;
            $srcX = ($imageWidth - $squareSize) / 2;
            $srcY = 0;
        } elseif ($imageWidth < $imageHeight) {
            $squareSize = $imageWidth;
            $srcX = 0;
            $srcY = ($imageHeight - $squareSize) / 2;
        } else {
            $squareSize = $imageWidth;
            $srcX = 0;
            $srcY = 0;
        }

        return [$srcX, $srcY, $squareSize];
    }

    /**
     * Create necessary directories for saving images.
     *
     * @param string $path
     * @return void
     * @throws Exception
     */
    private function createDirectories(string $path): void
    {
        $miniPath = "$path/mini";
        if (!file_exists($miniPath) && !mkdir($miniPath, 0755, true) && !is_dir($miniPath)) {
            throw new Exception("Failed to create directory: $miniPath");
        }
    }
}
