<?php

namespace App\MessageHandler;

use App\Enum\TaskStatusEnum;
use App\Exception\ImageNotFoundException;
use App\Exception\InvalidImageParameterException;
use App\Exception\UnsupportedImageExtension;
use App\Message\ApplyWatermarkMessage;
use App\Service\ImageFileManager;
use App\Service\TaskStatusService;
use App\Service\ApplyWatermarkService;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Throwable;

#[AsMessageHandler]
final readonly class ApplyWatermarkMessageHandler
{
    public function __construct(
        private TaskStatusService     $taskStatusRepository,
        private ApplyWatermarkService $watermarkService,
        private ImageFileManager      $imageFileManagerService,
        private LoggerInterface       $logger,
    ) {
    }

    /**
     * @param ApplyWatermarkMessage $message
     * @throws InvalidImageParameterException
     * @throws Throwable
     * @throws ImageNotFoundException
     * @throws UnsupportedImageExtension
     * @throws InvalidArgumentException
     */
    public function __invoke(ApplyWatermarkMessage $message): void
    {

        try {
            $this->taskStatusRepository->set($message->taskId, TaskStatusEnum::Pending);

            $watermarkText = $message->parameters['watermark_text'] ?? null;
            if (!$watermarkText) {
                throw new InvalidImageParameterException('Watermark text is required.');
            }

            $image = $this->watermarkService->applyWatermark(
                $message->pathToImage,
                $watermarkText,
            );

            $extension = strtolower(pathinfo($message->pathToImage, PATHINFO_EXTENSION));

            $this->imageFileManagerService->saveGdResource($message->taskId, $image, $extension);
            $this->taskStatusRepository->set($message->taskId, TaskStatusEnum::Done);

            $this->logger->info('Watermark applied successfully', ['taskId' => $message->taskId]);

        } catch (Throwable $e) {
            $this->taskStatusRepository->set($message->taskId, TaskStatusEnum::Failed);
            $this->logger->error('Failed to apply watermark', [
                'taskId'    => $message->taskId,
                'exception' => $e,
                'imagePath' => $message->pathToImage,
            ]);

            throw $e;
        }
    }
}
