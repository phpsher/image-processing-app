<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Throwable;

final readonly class SessionTaskManager
{
    /** @var string */
    private const string SESSION_KEY = 'tasks';

    /**
     * @param RequestStack $requestStack
     * @param LoggerInterface $logger
     */
    public function __construct(
        private RequestStack $requestStack,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param string $taskId
     * @return void
     */
    public function add(string $taskId): void
    {
        try {
            $session = $this->requestStack->getSession();
            if (!$session->isStarted()) {
                $session->start();
            }

            $tasks   = $session->get(self::SESSION_KEY, []);
            $tasks[] = $taskId;
            $session->set(self::SESSION_KEY, $tasks);

            $this->logger->info('Task added to session', ['taskId' => $taskId]);
        } catch (Throwable $e) {
            $this->logger->error('Failed to add task to session', [
                'taskId'    => $taskId,
                'exception' => $e,
            ]);
        }
    }

    /**
     * @return array
     */
    public function getAll(): array
    {
        try {
            $session = $this->requestStack->getSession();
            return $session->get(self::SESSION_KEY, []);
        } catch (Throwable $e) {
            $this->logger->error('Failed to get tasks from session', [
                'exception' => $e,
            ]);
            return [];
        }
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        try {
            $session = $this->requestStack->getSession();
            $session->remove(self::SESSION_KEY);

            $this->logger->info('All tasks cleared from session');
        } catch (Throwable $e) {
            $this->logger->error('Failed to clear tasks from session', [
                'exception' => $e,
            ]);
        }
    }
}
