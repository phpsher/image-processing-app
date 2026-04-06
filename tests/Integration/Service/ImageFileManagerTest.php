<?php

namespace App\Tests\Integration\Service;

use App\Exception\ImageNotFoundException;
use App\Exception\UnsupportedImageExtension;
use App\Service\ImageFileManager;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ImageFileManagerTest extends KernelTestCase
{
    private string $uploadDir;
    private string $processedDir;
    private ImageFileManager $fileManager;

    protected function setUp(): void
    {
        $this->uploadDir    = sys_get_temp_dir() . '/uploads_test';
        $this->processedDir = sys_get_temp_dir() . '/processed_test';

        $this->fileManager = new ImageFileManager(
            $this->uploadDir,
            $this->processedDir,
            new NullLogger()
        );
    }

    protected function tearDown(): void
    {
        $this->deleteDir($this->uploadDir);
        $this->deleteDir($this->processedDir);
    }

    private function deleteDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (glob($dir . '/*') as $file) {
            unlink($file);
        }

        rmdir($dir);
    }

    public function testSaveGdResourceCreatesFile(): void
    {
        $image = imagecreatetruecolor(100, 100);

        $path = $this->fileManager->saveGdResource(
            'test-image',
            $image,
            'jpg'
        );

        $this->assertFileExists($path);
    }

    public function testGetProcessedPathReturnsFile(): void
    {
        $image = imagecreatetruecolor(50, 50);

        $this->fileManager->saveGdResource(
            'task123',
            $image,
            'png'
        );

        $path = $this->fileManager->getProcessedPath('task123');

        $this->assertStringContainsString('task123', $path);
        $this->assertFileExists($path);
    }

    public function testGetProcessedPathThrowsException(): void
    {
        $this->expectException(ImageNotFoundException::class);

        $this->fileManager->getProcessedPath('non-existing-task');
    }

    public function testUnsupportedExtensionThrowsException(): void
    {
        $this->expectException(UnsupportedImageExtension::class);

        $image = imagecreatetruecolor(10, 10);

        $this->fileManager->saveGdResource(
            'bad-image',
            $image,
            'bmp'
        );
    }
}
