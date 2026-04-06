<?php

namespace App\Service;

use App\Exception\ImageNotFoundException;
use App\Exception\UnsupportedImageExtension;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

final readonly class ImageFileManager
{
    /**
     * @param string $uploadDir
     * @param string $processedImagesDir
     * @param LoggerInterface $logger
     */
    public function __construct(
        private string $uploadDir,
        private string $processedImagesDir,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param string $filename
     * @param UploadedFile $file
     * @return string
     * @throws Throwable
     */
    public function saveUploaded(string $filename, UploadedFile $file): string
    {
        try {
            if (!is_dir($this->uploadDir)) {
                mkdir($this->uploadDir, 0775, true);
            }

            $file->move($this->uploadDir, $filename);

            return $this->uploadDir . '/' . $filename;
        } catch (Throwable $e) {
            $this->logger->error('Failed to save uploaded file', [
                'filename'  => $filename,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * @param string $filename
     * @param $imageResource
     * @param string $extension
     * @return string
     * @throws Throwable
     * @throws UnsupportedImageExtension
     */
    public function saveGdResource(string $filename, $imageResource, string $extension): string
    {
        try {
            if (!is_dir($this->processedImagesDir)) {
                mkdir($this->processedImagesDir, 0775, true);
            }

            $outputPath = $this->processedImagesDir . '/' . $filename . '.' . $extension;

            switch (strtolower($extension)) {
                case 'jpg':
                case 'jpeg':
                    imagejpeg($imageResource, $outputPath, 90);
                    break;
                case 'png':
                    imagepng($imageResource, $outputPath, 6);
                    break;
                case 'gif':
                    imagegif($imageResource, $outputPath);
                    break;
                case 'webp':
                    imagewebp($imageResource, $outputPath, 90);
                    break;
                default:
                    throw new UnsupportedImageExtension("Unsupported image extension: $extension");
            }

            $this->logger->info('Image saved', ['path' => $outputPath]);

            return $outputPath;
        } catch (Throwable $e) {
            $this->logger->error('Failed to save GD resource', [
                'filename'  => $filename,
                'extension' => $extension,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * @param string $taskId
     * @return string
     * @throws ImageNotFoundException
     */
    public function getProcessedPath(string $taskId): string
    {
        $pattern = $this->processedImagesDir . '/' . $taskId . '.*';
        $files   = glob($pattern);

        if (!$files) {
            throw new ImageNotFoundException("Image $taskId not found or not processed");
        }

        return $files[0];
    }
}
