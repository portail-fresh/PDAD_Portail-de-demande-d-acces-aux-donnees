<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Repository\TypeDocumentRepository;
use App\State\Processor\TypeDocumentProcessor;
use App\State\Provider\TypeDocumentProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\Traits\TimestampableTrait;

#[ORM\Entity(repositoryClass: TypeDocumentRepository::class)]
#[ApiResource(
    operations: [
        new Post( // Ajouter ou modifier un type document
            uriTemplate: '/type-documents/upsert',
            openapi: new Operation(
                summary: 'Ajouter, Editer un type de document',
                description: 'Cette opération permet d`ajouter ou éditer un type de document',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'string',
                        ],
                        'description' => 'Id.',
                    ]),
                ],
                requestBody: new RequestBody(
                    description: 'Requête JSON pour créer ou éditer un type',
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'label' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                    'cohortId' => ['type' => 'integer',],
                                ],
                                'required' => ['cohortId', 'label']
                            ]
                        ]
                    ]),
                    required: true
                ),
            ),

            security: "is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'upsert-type',
            processor: TypeDocumentProcessor::class
        ),
        new Delete(
            uriTemplate: '/type-documents/{id}/delete',
            formats: 'json',
            description: 'Cette opération permet de supprimer un type par son ID.',
            name: 'delete-type',
            processor: TypeDocumentProcessor::class
        ),
        new GetCollection(
            uriTemplate: '/type-documents/list',
            openapi: new Operation(
                summary: 'Lister les types de documents',
                description: 'Cette opération permet de récupérer la liste des types de documents.',
                parameters: [
                    new Parameter(
                        name: 'cohortId',
                        in: 'query',
                        description: 'id du cohorte',
                        required: true,
                        schema: array('type' => 'integer')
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
                            'enum' => ['label', 'id'],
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
                                'label' => ['type' => 'string', 'description' => 'Filtrer par label'],
                            ]
                        ],
                        style: 'deepObject',
                        explode: true
                    ),
                    new Parameter(
                        name: 'compact',
                        in: 'query',
                        description: "'true' indique que on récupere la liste optimale des themes",
                        required: false,
                        schema: ['type' => 'boolean']
                    ),
                    new Parameter(
                        name: 'allDocumentTypes',
                        in: 'query',
                        description: "'true' indique que on récupere tout les types documents nn arvhivés y compris le type document interne",
                        required: false,
                        schema: ['type' => 'boolean']
                    ),
                ]
            ),
            paginationEnabled: false,
            deserialize: false,
            name: 'list-type-documents',
            provider: TypeDocumentProvider::class
        ),
    ]
)]
class TypeDocument
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $label = null;

    /**
     * @var Collection<int, Document>
     */
    #[ORM\ManyToMany(targetEntity: Document::class, inversedBy: 'typeDocuments')]
    private Collection $documents;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'typeDocuments')]
    private ?Cohort $cohort = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $reference = null;

    public function __construct()
    {
        $this->documents = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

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
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        $this->documents->removeElement($document);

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

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }
}
