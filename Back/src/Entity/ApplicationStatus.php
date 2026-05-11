<?php

namespace App\Entity;

use App\Repository\ApplicationStatusRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use App\State\Provider\ApplicationStatusProvider;

#[ApiResource(
    operations: [
        new GetCollection( // Liste des status que peut prendre la demande
            uriTemplate: '/applicationStatus/list',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer la liste des status',
                description: 'Cette opération permet de récupérer la liste des intervenants.',

            ),
            paginationEnabled: false,
            name: 'status-list',
            provider: ApplicationStatusProvider::class
        )
    ]
)]

#[ORM\Entity(repositoryClass: ApplicationStatusRepository::class)]
class ApplicationStatus
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\OneToMany(targetEntity: Application::class, mappedBy: 'applicationStatus')]
    private Collection $applications;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $statusKey = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $colorCode = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $nameEn = null;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
    }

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

    /**
     * @return Collection<int, Application>
     */
    public function getApplications(): Collection
    {
        return $this->applications;
    }

    public function addApplication(Application $application): static
    {
        if (!$this->applications->contains($application)) {
            $this->applications->add($application);
            $application->setApplicationStatus($this);
        }

        return $this;
    }

    public function removeApplication(Application $application): static
    {
        if ($this->applications->removeElement($application)) {
            // set the owning side to null (unless already changed)
            if ($application->getApplicationStatus() === $this) {
                $application->setApplicationStatus(null);
            }
        }

        return $this;
    }

    public function getStatusKey(): ?string
    {
        return $this->statusKey;
    }

    public function setStatusKey(?string $statusKey): static
    {
        $this->statusKey = $statusKey;

        return $this;
    }

    public function getColorCode(): ?string
    {
        return $this->colorCode;
    }

    public function setColorCode(?string $colorCode): static
    {
        $this->colorCode = $colorCode;

        return $this;
    }

    public function getNameEn(): ?string
    {
        return $this->nameEn;
    }

    public function setNameEn(?string $nameEn): static
    {
        $this->nameEn = $nameEn;

        return $this;
    }
}
