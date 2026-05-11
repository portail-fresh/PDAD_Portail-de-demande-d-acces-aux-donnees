<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\DatabaseRepository;
use App\State\Provider\DatabaseProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ApiResource(
    operations: [
        new Get( // Récupérer la liste des bases de données
            uriTemplate: '/database/list',
            formats: 'json',
            openapi: new Operation(
                summary: 'Récupérer la liste des bases de données',
                description: 'Cette opération permet de récupérer la liste des bases de données d\.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'nbPage',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => 'Numéro de page pour la pagination.'
                        ]
                    ]),
                    new \ArrayObject([
                        'name' => 'itemsPerPage',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => 'Nombre d’éléments par page.'
                        ]
                    ]),
                    new \ArrayObject([
                        'name' => 'search',
                        'in' => 'query',
                        'style' => 'deepObject',
                        'explode' => true,
                        'schema' => [
                            'type' => 'object',
                            'additionalProperties' => ['type' => 'string'],
                        ],
                        'required' => false,
                        'description' => 'Filtrage par champs spécifiques : name, cohortIds',
                    ]),
                    new \ArrayObject([
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'name', 'createdAt']
                        ],
                        'required' => false,
                        'description' => 'Direction de tri',
                    ]),
                    new \ArrayObject([
                        'name' => 'direction',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'ASC'
                        ],
                        'required' => false,
                        'description' => 'Direction du tri par date',
                    ]),
                    new \ArrayObject([
                        'name' => 'compact',
                        'in' => 'query',
                        'schema' => ['type' => 'boolean'],
                        'required' => false,
                        'description' => "'true' indique que on récupere la liste optimale des databases",
                    ])
                ]

            ),
            deserialize: false, // Utilisation du provider pour récupérer les bases de données
            name: 'database-list',
            provider: DatabaseProvider::class

        ),
    ]
)]
#[ORM\Entity(repositoryClass: DatabaseRepository::class)]
#[ORM\Table(name: '`database`')]
class Database
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\OneToMany(targetEntity: Application::class, mappedBy: 'cohortDatabase')]
    private Collection $applications;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /**
     * @var Collection<int, CohortDatabase>
     */
    #[ORM\OneToMany(targetEntity: CohortDatabase::class, mappedBy: 'base')]
    private Collection $cohortDatabases;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
        $this->cohortDatabases = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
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
            $application->setCohortDatabase($this);
        }

        return $this;
    }

    public function removeApplication(Application $application): static
    {
        if ($this->applications->removeElement($application)) {
            // set the owning side to null (unless already changed)
            if ($application->getCohortDatabase() === $this) {
                $application->setCohortDatabase(null);
            }
        }

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return Collection<int, CohortDatabase>
     */
    public function getCohortDatabases(): Collection
    {
        return $this->cohortDatabases;
    }

    public function addCohortDatabase(CohortDatabase $cohortDatabase): static
    {
        if (!$this->cohortDatabases->contains($cohortDatabase)) {
            $this->cohortDatabases->add($cohortDatabase);
            $cohortDatabase->setBase($this);
        }

        return $this;
    }

    public function removeCohortDatabase(CohortDatabase $cohortDatabase): static
    {
        if ($this->cohortDatabases->removeElement($cohortDatabase)) {
            // set the owning side to null (unless already changed)
            if ($cohortDatabase->getBase() === $this) {
                $cohortDatabase->setBase(null);
            }
        }

        return $this;
    }
}
