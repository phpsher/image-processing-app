<?php

namespace App\Service;

use App\Enum\TaskStatusEnum;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Throwable;

class TaskStatusService
{
    /** @var int */
    private const int TTL = 3600;

    /**
     * @param CacheInterface $cache
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param string $taskId
     * @param TaskStatusEnum $status
     * @return void
     * @throws Throwable
     * @throws InvalidArgumentException
     */
    public function set(string $taskId, TaskStatusEnum $status): void
    {
        try {
            $this->cache->delete($this->key($taskId));

            $this->cache->get($this->key($taskId), function (ItemInterface $item) use ($status) {
                $item->expiresAfter(self::TTL);
                return $status->value;
            });

            $this->logger->info('Task status set', [
                'taskId' => $taskId,
                'status' => $status->value,
            ]);
        } catch (Throwable $e) {
            $this->logger->error('Failed to set task status', [
                'taskId'    => $taskId,
                'status'    => $status->value,
                'exception' => $e,
            ]);
            throw $e;
        }
    }

    /**
     * @param string $taskId
     * @return TaskStatusEnum|null
     */
    public function get(string $taskId): ?TaskStatusEnum
    {
        try {
            $value = $this->cache->get($this->key($taskId), function (ItemInterface $item) {
                $item->expiresAfter(self::TTL);
                return null;
            });

            return $value !== null ? TaskStatusEnum::tryFrom($value) : null;
        } catch (Throwable $e) {
            $this->logger->error('Failed to get task status', [
                'taskId'    => $taskId,
                'exception' => $e,
            ]);
            return null;
        }
    }

    /**
     * @param string $taskId
     * @return void
     */
    public function delete(string $taskId): void
    {
        try {
            $this->cache->delete($this->key($taskId));
            $this->logger->info('Task status deleted', ['taskId' => $taskId]);
        } catch (Throwable $e) {
            $this->logger->error('Failed to delete task status', [
                'taskId'    => $taskId,
                'exception' => $e,
            ]);
        }
    }

    /**
     * @param string $taskId
     * @return string
     */
    private function key(string $taskId): string
    {
        return "task_status_$taskId";
    }
}
