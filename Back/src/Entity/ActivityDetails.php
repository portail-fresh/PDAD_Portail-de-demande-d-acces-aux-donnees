<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Repository\ActivityDetailsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Document;

#[ORM\Entity(repositoryClass: ActivityDetailsRepository::class)]
class ActivityDetails
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $propertyKey = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $propertyValue = null;

    #[ORM\ManyToOne(inversedBy: 'activityDetails')]
    private ?Activity $activity = null;

    #[ORM\OneToOne(inversedBy: 'activityDetails', cascade: ['persist', 'remove'])]
    private ?Document $document = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPropertyKey(): ?string
    {
        return $this->propertyKey;
    }

    public function setPropertyKey(string $propertyKey): static
    {
        $this->propertyKey = $propertyKey;

        return $this;
    }

    public function getPropertyValue(): ?string
    {
        return $this->propertyValue;
    }

    public function setPropertyValue(?string $propertyValue): static
    {
        $this->propertyValue = $propertyValue;

        return $this;
    }

    public function getActivity(): ?Activity
    {
        return $this->activity;
    }

    public function setActivity(?Activity $activity): static
    {
        $this->activity = $activity;

        return $this;
    }

    public function getDocument(): ?Document
    {
        return $this->document;
    }

    public function setDocument(?Document $document): static
    {
        $this->document = $document;

        return $this;
    }
}
