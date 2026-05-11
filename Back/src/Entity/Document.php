<?php

namespace App\Entity;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use Doctrine\DBAL\Types\Types;
use ApiPlatform\Metadata\Delete;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\DocumentRepository;
use App\Controller\DocumentController;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\State\Provider\DocumentProvider;
use App\Entity\Traits\TimestampableTrait;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Processor\DocumentProcessor;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\HttpFoundation\File\File;
use Doctrine\Common\Collections\ArrayCollection;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;

#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/document/upload-file',
            openapi: new Operation(
                summary: 'Upload d’un fichier',
                description: 'Télécharger un document.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'id' => [
                                        'type' => 'integer',
                                        'description' => 'Indique Id application/cohort.'
                                    ],
                                    'type' => [
                                        'type' => 'integer',
                                        'description' => 'Indique le type de document.'
                                    ],
                                    'description' => ['type' => 'string', 'description' => "Indique la description du document."],
                                    'type_upload' => [
                                        'type' => 'string',
                                        'enum' => ['upload_to_application', 'upload_to_cohort'],
                                        'description' => "Spécifie le type d`upload : application ou cohorte."
                                    ],
                                    'document' => ['type' => 'string', 'format' => 'binary', 'description' => 'Pièce jointe'],
                                ],
                                'required' => ['type']
                            ]
                        ]
                    ])
                )
            ),
            security: "is_granted('ROLE_RESEARCHER') or is_granted('ROLE_ADMIN') or is_granted('ROLE_SUPERADMIN')",
            deserialize: false,
            name: 'upload-document',
            processor: DocumentProcessor::class
        ),
        new Get(
            uriTemplate: '/document/view',
            name: 'view-document',
            provider: DocumentProvider::class,
            deserialize: false,
            openapi: new \ApiPlatform\OpenApi\Model\Operation(
                summary: 'Voir le document',
                description: 'Cette opération permet de visualiser le document.',
                parameters: [
                    new Parameter(
                        name: 'id',
                        in: 'query',
                        description: 'id du document',
                        required: true,
                        schema: ['type' => 'integer']
                    )
                ],

            )
         ),
        
        new Delete(
            uriTemplate: '/document/delete',
            formats: 'json',
            openapi: new Operation(
                summary: 'Supprimer un document',
                description: 'Supprimer un document.',
                parameters: [
                    new Parameter(
                        name: 'idDocument',
                        in: 'id',
                        description: 'Identifiant de la document.',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                ]
            ),
            description: 'Cette opération permet de supprimer un document.',
            deserialize: false,
            name: 'delete-document',
            processor: DocumentProcessor::class
        ),
        new GetCollection(
            uriTemplate: '/document/list',
            openapi: new Operation(
                summary: 'Liste des documents',
                description: 'Cette opération permet de récupérer la liste des documents cohortes / demandes.',
                parameters: [
                    new Parameter(
                        name: 'documentSpaceType',
                        in: 'query',
                        description: 'Type d\'espace documentaire (cohortDocuments ou applicationDocuments).',
                        required: true,
                        schema: [
                            'type' => 'string',
                            'enum' => ['cohortDocuments', 'applicationDocuments'],
                        ]
                    ),
                    new Parameter(
                        name: 'cohortId',
                        in: 'query',
                        description: 'Identifiant de la cohorte.',
                        required: false,
                        schema: ['type' => 'integer',]
                    ),
                    new Parameter(
                        name: 'applicationId',
                        in: 'query',
                        description: 'Identifiant de l\'application.',
                        required: false,
                        schema: [
                            'type' => 'integer',
                        ]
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
                            'enum' => ['createdAt', 'filename', 'documentTypes', 'description'],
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
                                'label' => ['type' => 'string', 'description' => 'Filtrer par label : documentTypeIds, name,description, dateStart, dateEnd'],
                            ]
                        ],
                        style: 'deepObject',
                        explode: true
                    )
                ]
            ),
            deserialize: false,
            name: 'list-documents',
            provider: DocumentProvider::class
        ),
        
        new Get(
            uriTemplate: '/document/download-all',
            openapi: new Operation(
                summary: 'Télécharger tous les documents',
                description: 'Cette opération permet de télécharger les documents cohortes / demandes.',
                parameters: [
                    new Parameter(
                        name: 'documentSpaceType',
                        in: 'query',
                        description: 'Type d\'espace documentaire (cohortDocuments ou applicationDocuments).',
                        required: true,
                        schema: [
                            'type' => 'string',
                            'enum' => ['cohortDocuments', 'applicationDocuments'],
                        ]
                    ),
                    new Parameter(
                        name: 'cohortId',
                        in: 'query',
                        description: 'Identifiant de la cohorte.',
                        required: false,
                        schema: ['type' => 'integer',]
                    ),
                    new Parameter(
                        name: 'applicationId',
                        in: 'query',
                        description: 'Identifiant de l\'application.',
                        required: false,
                        schema: [
                            'type' => 'integer',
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
                                'label' => ['type' => 'string', 'description' => 'Filtrer par label : documentTypeIds, name,description, dateStart, dateEnd'],
                            ]
                        ],
                        style: 'deepObject',
                        explode: true
                    )
                ]
            ),
            deserialize: false,
            name: 'document-download-all',
            provider: DocumentProvider::class
        ),

        new Get(
            uriTemplate: '/documents/{context}/{path}',
            openapi: new Operation(
                summary: 'Télécharger ou visualiser un document',
                description: 'Retourne un document sécurisé selon les droits utilisateur.',
                parameters: [
                    new Parameter(
                        name: 'context',
                        in: 'path',
                        required: true,
                        schema: [
                            'type' => 'string',
                        ]
                    ),
                    new Parameter(
                        name: 'path',
                        in: 'path',
                        required: true,
                        schema: ['type' => 'string',]
                    ),
                    new Parameter(
                        name: 'mode',
                        in: 'query',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['download', 'view'],
                        ]
                    ),
                ]
            ),
            deserialize: false,
            controller: DocumentController::class,
            name:'api_document'
        ),
        
    ]

)]
#[ORM\Entity(repositoryClass: DocumentRepository::class)]
#[Vich\Uploadable]
class Document
{
    use TimestampableTrait;
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Vich\UploadableField(mapping: 'document_upload', fileNameProperty: 'filename')]
    public ?File $file = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $filename = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $context = null;

    #[ORM\OneToOne(mappedBy: 'document', cascade: ['persist', 'remove'])]
    private ?ActivityDetails $activityDetails = null;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Publication $publication = null;

    /**
     * @var Collection<int, TypeDocument>
     */
    #[ORM\ManyToMany(targetEntity: TypeDocument::class, mappedBy: 'documents')]
    private Collection $typeDocuments;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    private ?Message $message = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $originFileName = null;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    private ?Cohort $cohort = null;

    public function __construct()
    {
        $this->typeDocuments = new ArrayCollection();

    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setFile(?File $file): void
    {
        $this->file = $file;
        if ($file) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(?string $filename): static
    {
        $this->filename = $filename;

        return $this;
    }

    public function getActivityDetails(): ?ActivityDetails
    {
        return $this->activityDetails;
    }

    public function setActivityDetails(?ActivityDetails $activityDetails): static
    {
        // unset the owning side of the relation if necessary
        if ($activityDetails === null && $this->activityDetails !== null) {
            $this->activityDetails->setDocument(null);
        }

        // set the owning side of the relation if necessary
        if ($activityDetails !== null && $activityDetails->getDocument() !== $this) {
            $activityDetails->setDocument($this);
        }

        $this->activityDetails = $activityDetails;

        return $this;
    }

    public function getPublication(): ?Publication
    {
        return $this->publication;
    }

    public function setPublication(?Publication $publication): static
    {
        $this->publication = $publication;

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
            $typeDocument->addDocument($this);
        }

        return $this;
    }

    public function removeTypeDocument(TypeDocument $typeDocument): static
    {
        if ($this->typeDocuments->removeElement($typeDocument)) {
            $typeDocument->removeDocument($this);
        }

        return $this;
    }

    public function getMessage(): ?Message
    {
        return $this->message;
    }

    public function setMessage(?Message $message): static
    {
        $this->message = $message;

        return $this;
    }

    /**
     * Utilisé par le DirectoryName pour déterminer le bon dossier
     */
    public function getContext(): ?string
    {
        return $this->context;
    }

    public function setContext(?string $context): static
    {
        $this->context = $context;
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

    public function getOriginFileName(): ?string
    {
        return $this->originFileName;
    }

    public function setOriginFileName(?string $originFileName): static
    {
        $this->originFileName = $originFileName;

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
