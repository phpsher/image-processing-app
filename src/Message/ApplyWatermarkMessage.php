<?php

namespace App\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('sync')]
final class ApplyWatermarkMessage
{
    public function __construct(
        public string $taskId,
        public string $pathToImage,
        public array  $parameters,
    ) {
    }
}
