<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\CohortRepository;
use App\State\Processor\CohortProcessor;
use App\State\Provider\CohortProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Doctrine\DBAL\Types\Types;

#[ApiResource(
    operations: [
        new Post( // Ajouter ou modifier une cohorte
            uriTemplate: '/cohort/upsert',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Ajouter, Editer une cohorte',
                description: 'Cette opération permet d\'ajouter ou éditer une cohorte',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'string',
                        ],
                        'description' => 'Id de la cohorte.',
                    ]),
                ],
                requestBody: new RequestBody(
                    description: 'Requête JSON pour créer ou éditer une cohorte',
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'acronym' => ['type' => 'string'],
                                    'responsable' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'string', 'description' => "Responsable(s) cohort."]
                                    ],
                                    'webSite' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                    'userIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer', 'description' => "Id de l\'administrateur à affecter à la cohorte."]
                                    ],
                                    'document' => ['type' => 'string', 'format' => 'binary', 'description' => 'Image cohorte facultative'],

                                ],
                                'required' => ['name']
                            ]
                        ]
                    ]),
                    required: true
                ),
            ),
            security: "is_granted('ROLE_SUPERADMIN') or is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'upsert-cohort',
            processor: CohortProcessor::class
        ),
        new Delete(
            uriTemplate: '/cohort/{id}/delete',
            formats: 'json',
            description: 'Cette opération permet d\'archiver une cohorte.',
            name: 'delete-cohort',
            security: "is_granted('ROLE_SUPERADMIN') or is_granted('ROLE_ADMIN')",
            processor: CohortProcessor::class
        ),
        new Get( // Récupérer la liste des projets
            uriTemplate: '/cohort/list',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer la liste des cohortes',
                description: 'Cette opération permet de récupérer la liste des cohortes d\.',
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
                        'description' => 'Filtrage par champs spécifiques : name, isArchived, userIds, themeIds, databaseId',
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
                        'schema' => [
                            'type' => 'boolean',
                            'default' => 'false'
                        ],
                        'required' => false,
                        'description' => "'true' indique que l’appel API provient d’un filtre",
                    ]),
                    new \ArrayObject([
                        'name' => 'myCohorts',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'boolean',
                            'default' => 'false'
                        ],
                        'required' => false,
                        'description' => "'true' indique que la liste renvoyée contient uniquement les cohortes administrées par l’utilisateur connecté.",
                    ])
                ]

            ),
            deserialize: false,
            name: 'list-cohorts',
            provider: CohortProvider::class // Utilisation du provider pour récupérer les cohortes

        ),
        new Get( // Récupérer les détails de la cohorte
            uriTemplate: '/cohort/{id}/detail',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer les détails d\'une cohote',
                description: 'Cette opération permet de récupérer les détails d\'une cohote',

            ),
            deserialize: false,
            name: 'cohort-detail',
            provider: CohortProvider::class

        ),
        new Post( //  assignement administrateur(s) aux cohorte(s)
            uriTemplate: '/cohort/assign-admin',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Assignement administrateur(s) aux cohorte(s)',
                description: 'Cette opération permet  assignement administrateur(s) aux cohorte(s)',
                requestBody: new RequestBody(
                    description: 'Requête JSON pour assignement administrateur(s) aux cohorte(s)',
                    content: new \ArrayObject(array: [
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'userIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer', 'description' => 'Id de l\'administrateur à affecter à la cohorte.']
                                    ],
                                    'cohortIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer', 'description' => 'Id de cohorte à affecter à l\'administrateur.']
                                    ],
                                    'assignmentType' => [
                                        'type' => 'string',
                                        'description' => 'Ce paramètre indique le type dl\'assignement "admins-to-cohort" ou bien "cohorts-to-admin"'
                                    ],
                                    'firstname' => ['type' => 'string'],
                                    'lastname' => ['type' => 'string'],
                                    'email' => ['type' => 'string'],
                                ],
                            ]
                        ]
                    ]),
                    required: true
                ),
            ),
            security: "is_granted('ROLE_SUPERADMIN') or is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'assign-admin',
            processor: CohortProcessor::class
        ),
    ]
)]
#[UniqueEntity('name', message: 'Ce nom est déjà utilisé.')]
#[ORM\Entity(repositoryClass: CohortRepository::class)]
class Cohort
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true, nullable: false)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = false;

    /**
     * @var Collection<int, UserProfile>
     */
    #[ORM\OneToMany(targetEntity: UserProfile::class, mappedBy: 'cohort',  cascade: ['persist'])]
    private Collection $userProfiles;

    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'cohort')]
    private Collection $documents;

    /**
     * @var Collection<int, CohortDatabase>
     */
    #[ORM\OneToMany(targetEntity: CohortDatabase::class, mappedBy: 'cohort')]
    private Collection $cohortDatabases;

    /**
     * @var Collection<int, Committee>
     */
    #[ORM\OneToMany(targetEntity: Committee::class, mappedBy: 'cohort')]
    private Collection $committees;

    /**
     * @var Collection<int, DataCategory>
     */
    #[ORM\OneToMany(targetEntity: DataCategory::class, mappedBy: 'cohort')]
    private Collection $dataCategories;

    /**
     * @var Collection<int, TypeDocument>
     */
    #[ORM\OneToMany(targetEntity: TypeDocument::class, mappedBy: 'cohort')]
    private Collection $typeDocuments;

    /**
     * @var Collection<int, Theme>
     */
    #[ORM\OneToMany(targetEntity: Theme::class, mappedBy: 'cohort')]
    private Collection $themes;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $acronym = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $responsable = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $webSite = null;

    public function __construct()
    {
        $this->userProfiles = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->cohortDatabases = new ArrayCollection();
        $this->committees = new ArrayCollection();
        $this->dataCategories = new ArrayCollection();
        $this->typeDocuments = new ArrayCollection();
        $this->themes = new ArrayCollection();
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
     * @return Collection<int, UserProfile>
     */
    public function getUserProfiles(): Collection
    {
        return $this->userProfiles;
    }

    public function addUserProfile(UserProfile $userProfile): static
    {
        if (!$this->userProfiles->contains($userProfile)) {
            $this->userProfiles->add($userProfile);
            $userProfile->setCohort($this);
        }

        return $this;
    }

    public function removeUserProfile(UserProfile $userProfile): static
    {
        if ($this->userProfiles->removeElement($userProfile)) {
            // set the owning side to null (unless already changed)
            if ($userProfile->getCohort() === $this) {
                $userProfile->setCohort(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setCohort($this);
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        if ($this->documents->removeElement($document)) {
            // set the owning side to null (unless already changed)
            if ($document->getCohort() === $this) {
                $document->setCohort(null);
            }
        }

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
            $cohortDatabase->setCohort($this);
        }

        return $this;
    }

    public function removeCohortDatabase(CohortDatabase $cohortDatabase): static
    {
        if ($this->cohortDatabases->removeElement($cohortDatabase)) {
            // set the owning side to null (unless already changed)
            if ($cohortDatabase->getCohort() === $this) {
                $cohortDatabase->setCohort(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Committee>
     */
    public function getCommittees(): Collection
    {
        return $this->committees;
    }

    public function addCommittee(Committee $committee): static
    {
        if (!$this->committees->contains($committee)) {
            $this->committees->add($committee);
            $committee->setCohort($this);
        }

        return $this;
    }

    public function removeCommittee(Committee $committee): static
    {
        if ($this->committees->removeElement($committee)) {
            // set the owning side to null (unless already changed)
            if ($committee->getCohort() === $this) {
                $committee->setCohort(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, DataCategory>
     */
    public function getDataCategories(): Collection
    {
        return $this->dataCategories;
    }

    public function addDataCategory(DataCategory $dataCategory): static
    {
        if (!$this->dataCategories->contains($dataCategory)) {
            $this->dataCategories->add($dataCategory);
            $dataCategory->setCohort($this);
        }

        return $this;
    }

    public function removeDataCategory(DataCategory $dataCategory): static
    {
        if ($this->dataCategories->removeElement($dataCategory)) {
            // set the owning side to null (unless already changed)
            if ($dataCategory->getCohort() === $this) {
                $dataCategory->setCohort(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, TypeDocument>
     */
    public function getTypeDocuments(): Collection
    {
        return $this->typeDocuments;
    }

    public function addTypeDocument(TypeDocument $typeDocument): static
    {
        if (!$this->typeDocuments->contains($typeDocument)) {
            $this->typeDocuments->add($typeDocument);
            $typeDocument->setCohort($this);
        }

        return $this;
    }

    public function removeTypeDocument(TypeDocument $typeDocument): static
    {
        if ($this->typeDocuments->removeElement($typeDocument)) {
            // set the owning side to null (unless already changed)
            if ($typeDocument->getCohort() === $this) {
                $typeDocument->setCohort(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Theme>
     */
    public function getThemes(): Collection
    {
        return $this->themes;
    }

    public function addTheme(Theme $theme): static
    {
        if (!$this->themes->contains($theme)) {
            $this->themes->add($theme);
            $theme->setCohort($this);
        }

        return $this;
    }

    public function removeTheme(Theme $theme): static
    {
        if ($this->themes->removeElement($theme)) {
            // set the owning side to null (unless already changed)
            if ($theme->getCohort() === $this) {
                $theme->setCohort(null);
            }
        }

        return $this;
    }

    public function getAcronym(): ?string
    {
        return $this->acronym;
    }

    public function setAcronym(?string $acronym): static
    {
        $this->acronym = $acronym;

        return $this;
    }

    public function getResponsable(): ?string
    {
        return $this->responsable;
    }

    public function setResponsable(?string $responsable): static
    {
        $this->responsable = $responsable;

        return $this;
    }

    public function getWebSite(): ?string
    {
        return $this->webSite;
    }

    public function setWebSite(?string $webSite): static
    {
        $this->webSite = $webSite;

        return $this;
    }
}
