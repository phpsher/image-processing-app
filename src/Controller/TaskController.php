<?php

namespace App\Controller;

use App\Service\SessionTaskManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route('/api/v1/tasks')]
final class TaskController extends AbstractController
{
    public function __construct(
        private readonly SessionTaskManager $sessionTaskService,
    ) {
    }

    #[Route('/', name: 'tasks_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        try {
            $tasks = $this->sessionTaskService->getAll();

            return $this->json([
                'data' => $tasks,
            ]);
        } catch (Throwable) {
            return $this->json([
                'error'   => true,
                'message' => 'Failed to retrieve tasks',
            ], 500);
        }
    }
}
