<?php
namespace App\Dto;

class TaskStatusDto
{
    public function __construct(
        private string $status,
        private array $images = []
    ) {}

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getImages(): array
    {
        return $this->images;
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'images' => $this->images,
        ];
    }
}
