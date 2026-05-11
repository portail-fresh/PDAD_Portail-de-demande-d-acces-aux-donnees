<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\ThemeRepository;
use App\State\Processor\ThemeProcessor;
use App\State\Provider\ThemeProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ApiResource(
    operations: [
        new Get( // Récupérer la liste des thèmes
            uriTemplate: '/theme/list',
            openapi: new Operation(
                summary: 'Récupérer la liste des thèmes',
                description: 'Cette opération permet de récupérer la liste des thèmes.',
                parameters: array(
                    new Parameter(
                        name: 'cohortId',
                        in: 'query',
                        description: 'id du cohorte',
                        required: false,
                        schema: array('type' => 'integer')
                    ),
                    new Parameter(
                        name: 'databaseId',
                        in: 'query',
                        description: 'id de base de données',
                        required: false,
                        schema: array('type' => 'integer')
                    ),
                    new Parameter(
                        name: 'nbPage',
                        in: 'query',
                        description: 'Numéro de page pour la pagination.',
                        required: false,
                        schema: array('type' => 'integer')
                    ),
                    new Parameter(
                        name: 'itemsPerPage',
                        in: 'query',
                        description: 'Nombre d’éléments par page.',
                        required: false,
                        schema: array('type' => 'integer')
                    ),
                    new Parameter(
                        name: 'search',
                        in: 'query',
                        description: 'Filtres avancés',
                        required: false,
                        schema: [
                            'type' => 'object',
                        ],
                        style: 'deepObject',
                        explode: true
                    ),
                    new Parameter(
                        name: 'orderBy',
                        in: 'query',
                        description: 'Champ de tri.',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['id', 'name', 'createdAt'],
                            'default' => 'createdAt'
                        ]
                    ),
                    new Parameter(
                        name: 'direction',
                        in: 'query',
                        description: 'Direction du tri par date',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'ASC'
                        ]
                    ),
                    new Parameter(
                        name: 'compact',
                        in: 'query',
                        description: "'true' indique que on récupere la liste optimale des themes",
                        required: false,
                        schema: ['type' => 'boolean']
                    )
                )

            ),
            deserialize: false, // Utilisation du provider pour récupérer les thèmes
            name: 'themes-list',
            provider: ThemeProvider::class

        ),

        new Post( // Ajouter ou modifier un theme
            uriTemplate: '/theme/upsert',
            openapi: new Operation(
                summary: 'Ajouter, Editer une theme',
                description: 'Cette opération permet d\'ajouter ou éditer un théme',
                parameters: [
                    new Parameter(
                        name: 'id',
                        in: 'query',
                        description: 'Id du theme.',
                        required: false,
                        schema: ['type' => 'integer']
                    )
                ],
                requestBody: new RequestBody(
                    description: 'Requête JSON pour créer ou éditer un theme',
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                    'cohortId' => ['type' => 'integer'],
                                ],
                                'required' => ['name', 'cohortId']
                            ]
                        ]
                    ]),
                    required: true
                ),
            ),

            security: "is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'upsert-theme',
            processor: ThemeProcessor::class
        ),
        new Delete(
            uriTemplate: '/theme/{id}/delete',
            requirements: ['id' => '\d+'],
            openapi: new Operation(
                summary: 'Supprimer un thème',
                description: 'Cette opération permet de supprimer un thème par son ID.',
            ),
            security: "is_granted('ROLE_ADMIN')",
            name: 'delete-theme',
            processor: ThemeProcessor::class
        )

    ]
)]
#[ORM\Entity(repositoryClass: ThemeRepository::class)]
class Theme
{

    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: false)]
    private string $name;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\ManyToMany(targetEntity: Application::class, mappedBy: 'themes')]
    private Collection $applications;

    #[ORM\ManyToOne(inversedBy: 'themes')]
    private ?Cohort $cohort = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = null;

    public function __construct()
    {
        $this->applications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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
            $application->addTheme($this);
        }

        return $this;
    }

    public function removeApplication(Application $application): static
    {
        if ($this->applications->removeElement($application)) {
            $application->removeTheme($this);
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

    public function isArchived(): ?bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(?bool $isArchived): static
    {
        $this->isArchived = $isArchived;

        return $this;
    }
}
