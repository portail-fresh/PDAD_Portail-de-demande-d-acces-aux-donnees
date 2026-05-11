<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\AffiliatedStructureRepository;
use App\State\Provider\AffiliatedStructureProvider;
use App\State\Processor\AffiliatedStructureProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use ApiPlatform\OpenApi\Model\Parameter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;


#[ORM\Entity(repositoryClass: AffiliatedStructureRepository::class)]

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/affiliated-structure/list',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer la liste des structures de rattachement',
                description: 'Cette API retourne la liste des identifiants et la désignation des structures de rattachement. Elle est utilisée dans les filtres.',
                parameters: [
                    new Parameter(
                        name: 'compact',
                        in: 'query',
                        description: "'true' indique que l’appel API provient d’un filtre",
                        required: false,
                        schema: ['type' => 'boolean']
                    ),
                    new Parameter(
                        name: 'nbPage',
                        in: 'query',
                        description: 'Numéro de page pour la pagination.',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                    new Parameter(
                        name: 'itemsPerPage',
                        in: 'query',
                        description: 'Nombre d’éléments par page.',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                    new Parameter(
                        name: 'orderBy',
                        in: 'query',
                        description: 'Champ de tri.',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['createdAt', 'designation', 'description'],
                            'default' => 'id'
                        ]
                    ),
                    new Parameter(
                        name: 'direction',
                        in: 'query',
                        description: 'Direction du tri.',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'ASC'
                        ]
                    ),
                    new Parameter(
                        name: 'search',
                        in: 'query',
                        description: 'Filtres avancés',
                        required: false,
                        schema: [
                            'type' => 'object',
                            'properties' => [
                                'label' => ['type' => 'string', 'description' => 'Filtrer par label : designation, description, createdAt'],
                            ]
                        ],
                        style: 'deepObject',
                        explode: true
                    ),
                ]
            ),
            deserialize: false,
            name: 'list',
            paginationEnabled: false,
            provider: AffiliatedStructureProvider::class
        ),
        new Post(
            uriTemplate: '/affiliated-structure/upsert',
            openapi: new Operation(
                summary: 'Ajouter ou éditer une structure de rattachement',
                description: 'Cette opération permet d\'ajouter ou modifier une structure de rattachement.',
                parameters: [
                    new Parameter(
                        name: 'id',
                        in: 'query',
                        description: 'ID de la structure à modifier.',
                        required: false,
                        schema: ['type' => 'integer']
                    )
                ],
                requestBody: new RequestBody(
                    description: 'Données de la structure à créer ou modifier',
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'designation' => ['type' => 'string'],
                                    'description' => ['type' => 'string']
                                ],
                                'required' => ['designation']
                            ]
                        ]
                    ]),
                    required: true
                )
            ),
            security: "is_granted('ROLE_SUPERADMIN')",
            deserialize: false,
            name: 'upsert-affiliated-structure',
            processor: AffiliatedStructureProcessor::class
        ),
        new Post(
            uriTemplate: '/affiliated-structure/archive/{id}',
            openapi: new Operation(
                summary: 'Archiver une structure de rattachement',
                description: 'Archiver une structure'
            ),
            security: "is_granted('ROLE_SUPERADMIN')",
            input: false,
            name: 'archive-structure',
            processor: AffiliatedStructureProcessor::class,
        )
    ]
)]
class AffiliatedStructure
{

    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $designation = null;


    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = false;

    /**
     * @var Collection<int, AffiliatedStructureUser>
     */
    #[ORM\OneToMany(targetEntity: AffiliatedStructureUser::class, mappedBy: 'affiliatedStructure')]
    private Collection $affiliatedStructureUsers;

    public function __construct()
    {
        $this->affiliatedStructureUsers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDesignation(): ?string
    {
        return $this->designation;
    }

    public function setDesignation(string $designation): static
    {
        $this->designation = $designation;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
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
     * @return Collection<int, AffiliatedStructureUser>
     */
    public function getAffiliatedStructureUsers(): Collection
    {
        return $this->affiliatedStructureUsers;
    }

    public function addAffiliatedStructureUser(AffiliatedStructureUser $affiliatedStructureUser): static
    {
        if (!$this->affiliatedStructureUsers->contains($affiliatedStructureUser)) {
            $this->affiliatedStructureUsers->add($affiliatedStructureUser);
            $affiliatedStructureUser->setAffiliatedStructure($this);
        }

        return $this;
    }

    public function removeAffiliatedStructureUser(AffiliatedStructureUser $affiliatedStructureUser): static
    {
        if ($this->affiliatedStructureUsers->removeElement($affiliatedStructureUser)) {
            // set the owning side to null (unless already changed)
            if ($affiliatedStructureUser->getAffiliatedStructure() === $this) {
                $affiliatedStructureUser->setAffiliatedStructure(null);
            }
        }

        return $this;
    }
}
