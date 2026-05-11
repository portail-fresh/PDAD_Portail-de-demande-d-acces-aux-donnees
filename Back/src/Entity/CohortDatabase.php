<?php

namespace App\Entity;

use App\Repository\CohortDatabaseRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Traits\TimestampableTrait;

#[ORM\Entity(repositoryClass: CohortDatabaseRepository::class)]
class CohortDatabase
{
    use TimestampableTrait;
    
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cohortDatabases')]
    private ?Cohort $cohort = null;

    #[ORM\ManyToOne(inversedBy: 'cohortDatabases')]
    private ?Database $base = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCohort(): ?Cohort
    {
        return $this->cohort;
    }

    public function setCohort(?Cohort $cohort): static
    {
        $this->cohort = $cohort;

        return $this;
    }

    public function getBase(): ?Database
    {
        return $this->base;
    }

    public function setBase(?Database $base): static
    {
        $this->base = $base;

        return $this;
    }
}
