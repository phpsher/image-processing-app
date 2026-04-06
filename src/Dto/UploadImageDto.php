<?php

namespace App\Dto;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

class UploadImageDto
{
    #[Assert\NotBlank(message: 'Processing type is required')]
    public ?string $type = null;

    #[Assert\NotNull(message: 'Image file is required')]
    #[Assert\File(
        maxSize: '10M',
        mimeTypes: [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ],
        mimeTypesMessage: 'Allowed mime types: (jpeg, png, webp, gif)'
    )]
    public ?UploadedFile $image = null;

    #[Assert\Type('array')]
    public array $parameters = [];
}
