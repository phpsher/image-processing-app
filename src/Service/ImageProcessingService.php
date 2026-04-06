<?php

namespace App\Service;

use App\Dto\UploadImageDto;
use App\Enum\TaskStatusEnum;
use App\Exception\UnsupportedImageTaskTypeException;
use App\Message\ApplyWatermarkMessage;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

final readonly class ImageProcessingService
{
    /**
     * @param MessageBusInterface $messageBus
     * @param SessionTaskManager $sessionTaskService
     * @param TaskStatusService $taskStatusService
     * @param ImageFileManager $imageFileManagerService
     * @param LoggerInterface $logger
     */
    public function __construct(
        private MessageBusInterface $messageBus,
        private SessionTaskManager  $sessionTaskService,
        private TaskStatusService   $taskStatusService,
        private ImageFileManager    $imageFileManagerService,
        private LoggerInterface     $logger
    ) {
    }

    /**
     * @param UploadImageDto $dto
     * @return string
     * @throws UnsupportedImageTaskTypeException
     * @throws ExceptionInterface
     * @throws Throwable
     */
    public function process(UploadImageDto $dto): string
    {
        $taskId = Uuid::uuid7()->toString();

        try {
            $filename = $taskId . '.' . $dto->image->guessExtension();
            $filepath = $this->imageFileManagerService->saveUploaded($filename, $dto->image);

            $message = match ($dto->type) {
                'set_watermark' => new ApplyWatermarkMessage($taskId, $filepath, $dto->parameters),
                default         => throw new UnsupportedImageTaskTypeException("Undefined task type $dto->type"),
            };

            $this->messageBus->dispatch($message);
            $this->taskStatusService->set($taskId, TaskStatusEnum::Pending);
            $this->sessionTaskService->add($taskId);

            $this->logger->info('Image task dispatched', ['taskId' => $taskId, 'type' => $dto->type]);

            return $taskId;
        } catch (Throwable $e) {
            $this->logger->error('Failed to process image upload', [
                'exception' => $e,
                'type'      => $dto->type ?? null,
            ]);
            throw $e;
        }
    }
}
