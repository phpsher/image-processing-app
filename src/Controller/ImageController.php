<?php

namespace App\Controller;

use App\Dto\UploadImageDto;
use App\Exception\ImageNotFoundException;
use App\Exception\InvalidImageParameterException;
use App\Exception\UnsupportedImageExtension;
use App\Exception\UnsupportedImageTaskTypeException;
use App\Service\ImageFileManager;
use App\Service\ImageProcessingService;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Throwable;

#[Route('/api/v1/images')]
final class ImageController extends AbstractController
{
    /**
     * @param ValidatorInterface $validator
     * @param ImageProcessingService $imageProcessingService
     * @param ImageFileManager $imageFileManager
     */
    public function __construct(
        private readonly ValidatorInterface     $validator,
        private readonly ImageProcessingService $imageProcessingService,
        private readonly ImageFileManager       $imageFileManager,
    ) {
    }

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws Throwable
     */
    #[
        Route('/', name: 'images_store', methods: ['POST'])]
    public function store(Request $request): JsonResponse
    {
        $dto             = new UploadImageDto();
        $dto->type       = $request->request->get('type');
        $dto->image      = $request->files->get('image');
        $dto->parameters = json_decode($request->request->get('parameters', '{}'), true, JSON_THROW_ON_ERROR);

        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = $error->getMessage();
            }

            return $this->json(['errors' => $errorMessages], 400);
        }

        try {
            $taskId = $this->imageProcessingService->process($dto);

            return $this->json([
                'message' => 'Upload successfully',
                'data'    => ['taskId' => $taskId],
            ]);
        } catch (
            InvalidImageParameterException|
            UnsupportedImageExtension|
            JsonException |
            UnsupportedImageTaskTypeException $e
        ) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/{taskId}', name: 'images_download', methods: ['GET'])]
    public function download(string $taskId): Response
    {
        try {
            $filePath = $this->imageFileManager->getProcessedPath($taskId);

            $response = new BinaryFileResponse($filePath);
            $response->setContentDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                basename($filePath)
            );

            return $response;

        } catch (ImageNotFoundException $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        } catch (Throwable) {
            return $this->json(['error' => 'Internal server error'], 500);
        }
    }
}
