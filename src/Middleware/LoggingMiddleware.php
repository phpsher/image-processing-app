<?php

namespace App\Middleware;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Throwable;

final readonly class LoggingMiddleware implements MiddlewareInterface
{
    /**
     * @param LoggerInterface $logger
     */
    public function __construct(private LoggerInterface $logger)
    {
    }

    /**
     * @param Envelope $envelope
     * @param StackInterface $stack
     * @return Envelope
     * @throws ExceptionInterface
     * @throws Throwable
     */
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $this->logger->info('Processing message', ['message' => $envelope->getMessage()]);

        try {
            $result = $stack->next()->handle($envelope, $stack);
            $this->logger->info('Message processed successfully', ['message' => $envelope->getMessage()]);
            return $result;
        } catch (Throwable $e) {
            $this->logger->error('Error processing message', [
                'message'   => $envelope->getMessage(),
                'exception' => $e,
            ]);

            throw $e;
        }
    }
}
