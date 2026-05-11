<?php

namespace App\Entity;

use App\Repository\AffiliatedStructureUserRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Traits\TimestampableTrait;

#[ORM\Entity(repositoryClass: AffiliatedStructureUserRepository::class)]
class AffiliatedStructureUser
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'affiliatedStructureUsers')]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'affiliatedStructureUsers')]
    private ?AffiliatedStructure $affiliatedStructure = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getAffiliatedStructure(): ?AffiliatedStructure
    {
        return $this->affiliatedStructure;
    }

    public function setAffiliatedStructure(?AffiliatedStructure $affiliatedStructure): static
    {
        $this->affiliatedStructure = $affiliatedStructure;

        return $this;
    }
}
