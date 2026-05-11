<?php

namespace App\Entity;

use App\Repository\NotificationTextRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationTextRepository::class)]
class NotificationText
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $objectEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contentEmail = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getObjectEmail(): ?string
    {
        return $this->objectEmail;
    }

    public function setObjectEmail(?string $objectEmail): static
    {
        $this->objectEmail = $objectEmail;

        return $this;
    }

    public function getContentEmail(): ?string
    {
        return $this->contentEmail;
    }

    public function setContentEmail(?string $contentEmail): static
    {
        $this->contentEmail = $contentEmail;

        return $this;
    }
}
