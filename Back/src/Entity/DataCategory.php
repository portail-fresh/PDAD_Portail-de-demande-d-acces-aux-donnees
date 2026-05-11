<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\DataCategoryRepository;
use App\State\Processor\DataCategoryProcessor;
use App\State\Provider\DataCategoryProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;


#[ApiResource(
    operations: [
        new Post( // Ajouter ou modifier une catégorie de donnée
            uriTemplate: '/data-category/upsert',
            openapi: new Operation(
                summary: 'Ajouter, éditer une catégorie de donnée',
                description: 'Cette opération permet d\'ajouter ou éditer une catégorie de donnée',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                        ],
                        'description' => 'Id de la catégorie.',
                    ]),
                ],
                requestBody: new RequestBody(
                    description: 'Requête JSON pour créer ou éditer une catégorie de donnée',
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                    'cohortId' => ['type' => 'integer'],
                                ],
                                'required' => ['name']
                            ]
                        ]
                    ]),
                    required: true
                ),
            ),

            security: "is_granted('ROLE_ADMIN')",
            read: false,
            deserialize: false,
            name: 'upsert-data-category',
            processor: DataCategoryProcessor::class
        ),
        new Get( // Récupérer la liste des catégories de données
            uriTemplate: '/data-category/list',
            openapi: new Operation(
                summary: 'Récupérer la liste des catégories de données',
                description: 'Cette opération permet de récupérer la liste des une catégories de données d\.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'cohortId',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => "L'id du cohorte"
                        ]
                    ]),
                    new \ArrayObject([
                        'name' => 'databaseId',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => "L'id du base de donnés"
                        ]
                    ]),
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
                        'description' => 'Filtrage par champs spécifiques : name, description, userIds',
                    ]),
                    new \ArrayObject([
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'name', 'createdAt', 'description']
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
                        'schema' => [
                            'type' => 'boolean',
                            'default' => 'false'
                        ],
                        'required' => false,
                        'description' => "'true' indique que on récupere la liste optimale des catégories",
                    ])
                ]

            ),
            deserialize: false,
            name: 'dataCategory-list',
            provider: DataCategoryProvider::class
        ),
        new Post(
            uriTemplate: '/data-category/{id}/archive',
            openapi: new Operation(
                summary: 'Archiver une catégorie de données',
                description: 'Cette opération permet d\'archiver une catégorie de données.',
            ),
            security: "is_granted('ROLE_ADMIN')",
            input: false, // Ceci supprime la charge utile par défaut
            deserialize: false,
            name: 'archive-data-category',
            processor: DataCategoryProcessor::class
        ),
    ]
)]
#[ORM\Entity(repositoryClass: DataCategoryRepository::class)]
class DataCategory
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = false;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\ManyToMany(targetEntity: Application::class, mappedBy: 'dataCategories')]
    private Collection $applications;

    #[ORM\ManyToOne(inversedBy: 'dataCategories')]
    private ?Cohort $cohort = null;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function isArchived(): ?bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(?bool $isArchived): static
    {
        $this->isArchived = $isArchived;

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
            $application->addDataCategory($this);
        }

        return $this;
    }

    public function removeApplication(Application $application): static
    {
        if ($this->applications->removeElement($application)) {
            $application->removeDataCategory($this);
        }

        return $this;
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
}
