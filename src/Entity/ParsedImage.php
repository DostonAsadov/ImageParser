<?php

namespace App\Entity;

use App\Repository\ParsedImageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParsedImageRepository::class)]
class ParsedImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $path_of_image = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPathOfImage(): ?string
    {
        return $this->path_of_image;
    }

    public function setPathOfImage(string $path_of_image): static
    {
        $this->path_of_image = $path_of_image;

        return $this;
    }
}
