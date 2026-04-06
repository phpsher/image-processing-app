<?php

namespace App\Service;

use App\Exception\ImageNotFoundException;
use App\Exception\InvalidImageParameterException;
use GdImage;
use Psr\Log\LoggerInterface;
use Throwable;

final class ApplyWatermarkService
{
    /**
     * @var int
     */
    private int $fontSize = 20;

    /**
     * @var array|int[]
     */
    private array $color = [255, 255, 255];

    /**
     * @param string $fontPath
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly string $fontPath,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param string $imagePath
     * @param string $watermarkText
     * @return GdImage
     * @throws ImageNotFoundException
     * @throws InvalidImageParameterException
     * @throws Throwable
     */
    public function applyWatermark(string $imagePath, string $watermarkText): GdImage
    {
        if (!file_exists($imagePath)) {
            $this->logger->error('Image file not found', ['path' => $imagePath]);
            throw new ImageNotFoundException("Image not found: $imagePath");
        }

        $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));

        try {
            $image = $this->createImageResource($imagePath, $extension);
            $this->addTextWatermark($image, $watermarkText);
        } catch (Throwable $e) {
            $this->logger->error('Failed to apply watermark', [
                'path'      => $imagePath,
                'exception' => $e,
            ]);
            throw $e;
        }

        $this->logger->info('Watermark applied successfully', ['path' => $imagePath]);

        return $image;
    }

    /**
     * @param string $path
     * @param string $extension
     * @return GdImage
     * @throws InvalidImageParameterException
     */
    private function createImageResource(string $path, string $extension): GdImage
    {
        $image = match ($extension) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'png'   => @imagecreatefrompng($path),
            'gif'   => @imagecreatefromgif($path),
            'webp'  => @imagecreatefromwebp($path),
            default => throw new InvalidImageParameterException('Unsupported image format: ' . $extension),
        };

        if (!$image) {
            throw new InvalidImageParameterException('Failed to open image.');
        }

        return $image;
    }

    /**
     * @param GdImage $image
     * @param string $text
     * @return void
     */
    private function addTextWatermark(GdImage $image, string $text): void
    {
        [$r, $g, $b] = $this->color;
        $color       = imagecolorallocate($image, $r, $g, $b);
        $margin      = 10;

        $bbox      = imagettfbbox($this->fontSize, 0, $this->fontPath, $text);
        $textWidth = abs($bbox[2] - $bbox[0]);
        $x         = imagesx($image) - $textWidth - $margin;
        $y         = imagesy($image) - $margin;

        imagettftext($image, $this->fontSize, 0, $x, $y, $color, $this->fontPath, $text);
    }
}
