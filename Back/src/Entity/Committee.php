<?php

namespace App\Entity;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Delete;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\CommitteeRepository;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\Traits\TimestampableTrait;
use App\State\Provider\CommitteeProvider;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Processor\CommitteeProcessor;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use phpDocumentor\Reflection\DocBlock\Tags\Param;

#[
    ApiResource(
        operations: [
            new Post( // Ajout ou modification d`une comité
                uriTemplate: '/committee/upsert',
                openapi: new Operation(
                    summary: 'Ajout ou modification d\'une comité',
                    description: 'Cette opération permet de créer ou modifier une comité.',
                    parameters: [
                        new \ArrayObject([
                            'name' => 'id',
                            'in' => 'query',
                            'required' => false,
                            'schema' => [
                                'type' => 'integer',
                            ],
                            'description' => 'Id de la comité.',
                        ]),
                    ],
                    requestBody: new RequestBody(
                        content: new \ArrayObject([
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'name' => [
                                            'type' => 'string',
                                            'description' => 'Nom de la comité.',
                                        ],
                                        'description' => [
                                            'type' => 'string',
                                            'description' => 'Description de la comité.',
                                        ],
                                        'userIds' => [
                                            'type' => 'array',
                                            'description' => 'liste des identifiants des utilisateurs.',
                                        ],
                                        'cohortId' => [
                                            'type' => 'integer',
                                            'description' => 'Id de la cohorte à laquelle la comité est associée.',
                                        ]
                                    ],
                                    'required' => ['name', 'cohortId'],
                                ],
                            ],
                        ])
                    )
                ),
                security: "is_granted('ROLE_ADMIN')",
                read: false,
                deserialize: false,
                name: 'edit-committee',
                processor: CommitteeProcessor::class
            ),
            new Get( // Récupérer la liste des comités
                uriTemplate: '/committee/list',
                openapi: new Operation(
                    summary: 'Récupérer la liste des comités',
                    description: 'Cette opération permet de récupérer la liste des comités d\.',
                    parameters: [
                        new Parameter(
                            name: 'cohortId',
                            in: 'query',
                            required: true,
                            schema: ['type' => 'integer'],
                            description: 'Id de cohort pour filtrer les comités.'
                        ),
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
                            'description' => "'true' indique que l’appel API provient d’un filtre",
                        ]),

                    ]

                ),
                deserialize: false, // Utilisation du provider pour récupérer les comités
                name: 'committee-list',
                provider: CommitteeProvider::class

            ),
            new Delete(
                uriTemplate: '/committee/{id}/delete',
                formats: 'json',
                description: 'Cette opération permet d\'archiver une comité.',
                name: 'delete-committee',
                processor: CommitteeProcessor::class
            ),
            new Post( // Affectation intervenant(s) à la comité
                uriTemplate: '/committee/{id}/affect-operators',
                openapi: new Operation(
                    summary: 'Affectation intervenant(s) à la comité',
                    description: 'Cette opération permet l\'affectation intervenant(s) à la comité.',
                    requestBody: new RequestBody(
                        content: new \ArrayObject([
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'userIds' => [
                                            'type' => 'array',
                                            'description' => 'liste des identifiants des intervenants.',
                                        ]
                                    ],
                                    'required' => ['userIds'],
                                ],
                            ],
                        ])
                    )
                ),
                deserialize: false,
                name: 'affect-operators',
                processor: CommitteeProcessor::class
            ),
        ]
    )
]
#[ORM\Entity(repositoryClass: CommitteeRepository::class)]
class Committee
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = false;

    /**
     * @var Collection<int, Activity>
     */
    #[ORM\ManyToMany(targetEntity: Activity::class, mappedBy: 'committees')]
    private Collection $activities;

    /**
     * @var Collection<int, CommitteeUserProfile>
     */
    #[ORM\OneToMany(targetEntity: CommitteeUserProfile::class, mappedBy: 'committee')]
    private Collection $committeeUserProfiles;

    #[ORM\ManyToOne(inversedBy: 'committees')]
    private ?Cohort $cohort = null;

    public function __construct()
    {
        $this->activities = new ArrayCollection();
        $this->committeeUserProfiles = new ArrayCollection();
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
    public function getActivities(): Collection
    {
        return $this->activities;
    }

    public function addActivity(Activity $activity): static
    {
        if (!$this->activities->contains($activity)) {
            $this->activities->add($activity);
            $activity->addCommittee($this); // synchronisation
        }

        return $this;
    }

    public function removeActivity(Activity $activity): static
    {
        if ($this->activities->removeElement($activity)) {
            $activity->removeCommittee($this); // synchronisation
        }

        return $this;
    }

    /**
     * @return Collection<int, CommitteeUserProfile>
     */
    public function getCommitteeUserProfiles(): Collection
    {
        return $this->committeeUserProfiles;
    }

    public function addCommitteeUserProfile(CommitteeUserProfile $committeeUserProfile): static
    {
        if (!$this->committeeUserProfiles->contains($committeeUserProfile)) {
            $this->committeeUserProfiles->add($committeeUserProfile);
            $committeeUserProfile->setCommittee($this);
        }

        return $this;
    }

    public function removeCommitteeUserProfile(CommitteeUserProfile $committeeUserProfile): static
    {
        if ($this->committeeUserProfiles->removeElement($committeeUserProfile)) {
            // set the owning side to null (unless already changed)
            if ($committeeUserProfile->getCommittee() === $this) {
                $committeeUserProfile->setCommittee(null);
            }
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
