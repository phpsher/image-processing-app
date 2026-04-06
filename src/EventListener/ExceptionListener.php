<?php

namespace App\EventListener;

use App\Exception\ImageNotFoundException;
use App\Exception\InvalidImageParameterException;
use App\Exception\UnsupportedImageExtension;
use App\Exception\UnsupportedImageTaskTypeException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[AsEventListener(event: 'kernel.exception', method: 'onKernelException')]
final readonly class ExceptionListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        // Логируем все исключения
        $this->logger->error('Exception caught', [
            'message'   => $exception->getMessage(),
            'exception' => $exception,
            'file'      => $exception->getFile(),
            'line'      => $exception->getLine(),
            'trace'     => $exception->getTraceAsString(),
        ]);

        // Определяем HTTP статус
        $status  = 500;
        $message = 'Internal Server Error';

        if ($exception instanceof HttpExceptionInterface) {
            $status  = $exception->getStatusCode();
            $message = $exception->getMessage();
        } elseif ($exception instanceof ImageNotFoundException) {
            $status  = 404;
            $message = $exception->getMessage();
        } elseif ($exception instanceof InvalidImageParameterException || $exception instanceof UnsupportedImageExtension || $exception instanceof UnsupportedImageTaskTypeException) {
            $status  = 400;
            $message = $exception->getMessage();
        }

        $response = new JsonResponse([
            'error'   => true,
            'message' => $message,
            'code'    => $status,
        ], $status);

        $event->setResponse($response);
    }
}
