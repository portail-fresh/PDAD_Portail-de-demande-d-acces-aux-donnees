<?php

namespace App\Entity;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Delete;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\ApplicationRepository;
use App\State\Processor\MessageProcessor;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Provider\ApplicationProvider;
use Doctrine\Common\Collections\Collection;
use App\State\Processor\ApplicationProcessor;
use Doctrine\Common\Collections\ArrayCollection;

#[ApiResource(
    operations: [
        new Post( // récpère la référence de DOI de l\'article depuis son nom
            uriTemplate: '/application/doi',
            openapi: new Operation(
                summary: 'Récupération de la référence de DOI de l\'article',
                description: 'Cette opération permet de récupérer la référence de DOI de l\'article.',
                requestBody: new RequestBody(
                    description: 'Requête JSON pour récupérer la référence de DOI de l\'article.',
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'doi' => [
                                        'type' => 'string',
                                        'description' => 'DOI de l\'article pour lequel récupérer le titre'
                                    ]
                                ],
                                'required' => ['doi']
                            ]
                        ]
                    ]),
                    required: false
                ),

            ),
            deserialize: false,
            name: 'get-doi-reference',
            processor: ApplicationProcessor::class
        ),
        new Post(
            uriTemplate: '/application/{id}/decision',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Prendre une décision sur une application',
                description: 'Valider ou refuser une application, avec un justificatif en pièce jointe.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'is_favorable' => [
                                        'type' => 'boolean',
                                        'description' => 'Indique si la décision est favorable ou non.'
                                    ],
                                    'document' => [
                                        'type' => 'string',
                                         'format' => 'binary',
                                        'description' => 'Pièce jointe facultative'
                                        ],
                                    'note' => [
                                        'type' => 'string',
                                        'description' => "Note ajoutée par l’administrateur concernant la décision"
                                    ]
                                ],
                                'required' => ['is_favorable', 'note']
                            ]
                        ]
                    ])
                )
            ),
            security: "is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'post-decision',
            processor: ApplicationProcessor::class
        ),
        new Post(
            uriTemplate: '/application/{id}/evaluation',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Evaluer une application',
                description: 'Evaluer une application, avec un justificatif en pièce jointe.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'is_favorable' => ['type' => 'boolean', 'description' => "Indique si l'évaluation est favorable ou non."],
                                    'document' => ['type' => 'string', 'format' => 'binary', 'description' => 'Pièce jointe facultative'],
                                    'note' => ['type' => 'string', 'description' => "Note ajoutée par l'intervenant concernant l'évaluation"]
                                ],
                                'required' => ['note', 'is_favorable']
                            ]
                        ]
                    ])
                )
            ),
            deserialize: false,
            name: 'post-evaluation',
            processor: ApplicationProcessor::class
        ),
        new Get( // Récupérer la liste des demandes
            uriTemplate: '/application/list',
            openapi: new Operation(
                summary: 'Récupérer la liste des demandes',
                description: 'Cette opération permet de récupérer la liste de demandes.',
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
                        'description' => 'Filtrage par champs spécifiques : title, lastname, acronym, dbName, cohortName,dateStart, dateEnd, updatedAtStart, updatedAtEnd, status, themeIds',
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
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'createdAt', 'fullName', 'updatedAt', 'title', 'acronym', 'bdd', 'status']
                        ],
                        'required' => false,
                        'description' => 'Direction de tri',
                    ])
                ]
            ),
            deserialize: false,
            name: 'list-applications',
            provider: ApplicationProvider::class
        ),
        new Get( // Récupérer la liste de mes demandes
            uriTemplate: '/application/my-list',
            openapi: new Operation(
                summary: 'Récupérer la liste de mes demandes',
                description: 'Cette opération permet de récupérer la liste de mes demandes.',
                parameters: [
                    new Parameter(
                        name: 'nbPage',
                        in: 'query',
                        description: 'Numéro de page pour la pagination.',
                        required: false,
                        schema: ['type' => 'integer', 'default' => 1]
                    ),
                    new Parameter(
                        name: 'itemsPerPage',
                        in: 'query',
                        description: 'Nombre d’éléments par page.',
                        required: false,
                        schema: ['type' => 'integer', 'default' => 10]
                    ),
                    new Parameter(
                        name: 'search',
                        in: 'query',
                        description: 'Filtrage par champs spécifiques : title, lastname, acronym, dbName, cohortName, dateStart, dateEnd, status, themeIds',
                        required: false,
                        schema: [
                            'type' => 'object',
                            'additionalProperties' => ['type' => 'string']
                        ],
                        style: 'deepObject',
                        explode: true
                    ),
                    new Parameter(
                        name: 'direction',
                        in: 'query',
                        description: 'Direction du tri par date',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'DESC'
                        ]
                    ),
                    new Parameter(
                        name: 'orderBy',
                        in: 'query',
                        description: 'Champ utilisé pour trier la liste',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'enum' => ['id', 'fullName', 'lastname', 'acronym', 'title', 'createdAt'],
                            'default' => 'createdAt'
                        ]
                    ),
                ],
            ),
            deserialize: false, // Utilisation du provider pour récupérer les demandes
            name: 'my-applications',
            provider: ApplicationProvider::class
        ),
        new Get( // Récupérer la liste des étapes
            uriTemplate: 'application/steps',
            openapi: new Operation(
                summary: 'Récupérer la liste des étapes',
                description: 'Cette opération permet de récupérer la liste des étapes de la demande d\.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                        ],
                        'description' => 'Id de la demande.',
                    ]),
                ]
            ),
            input: false,
            deserialize: false,
            name: 'application-steps',
            provider: ApplicationProvider::class

        ),
        new Get( // Récupérer la détails d'évaluation d'un expert
            uriTemplate: '/application/{id}/evaluation/details',
            formats: ['json'],
            openapi: new Operation(
                summary: "Récupérer la détails d'évaluation ",
                description: "Cette opération permet de récupérer les détails d'evaluation.",
            ),
            security: "is_granted('ROLE_OPERATOR')",
            name: 'evaluation-details',
            provider: ApplicationProvider::class
        ),
        new Get( //Récupérer les détails de la décision d'évaluation d'un admin
            uriTemplate: '/application/{id}/decision/details',
            formats: ['json'],
            openapi: new Operation(
                summary: "Récupérer les détails de la décision d'évaluation",
                description: "Cette opération permet de récupérer les détails de la décision d'évaluation pour une application donnée.",
            ),
            name: 'decision-details',
            provider: ApplicationProvider::class
        ),
        new Post( // Assigner une demande à une liste utilisateurs et/ou de comités
            uriTemplate: '/application/{id}/assignment',
            openapi: new Operation(
                summary: 'Assigner une application à des utilisateurs et comités',
                description: 'Cette opération permet d’assigner une demande à une liste d’utilisateurs et de comités.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'userIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer'],
                                        'description' => 'Liste d’IDs des utilisateurs(experts) à assigner'
                                    ],
                                    'committeeIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer'],
                                        'description' => 'Liste d’IDs des comités à assigner'
                                    ]
                                ],
                                'required' => ['userIds']
                            ]
                        ]
                    ]),
                    required: true
                )
            ),
            deserialize: false,
            name: 'assign-application',
            processor: ApplicationProcessor::class
        ),
        new Get( // Récupérer la liste des avis liés à la demande
            uriTemplate: '/application/evaluation-list',
            openapi: new Operation(
                summary: 'Récupérer la liste des avis liés à la demande',
                description: 'Cette opération permet de récupérer la liste des avis liés à la demande\.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                        ],
                        'description' => 'Id de la demande.',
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
                        'description' => 'Filtrage par champs spécifiques : createdByIds, note, isFavorable, dateFrom, dateTo, documentName',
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
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['createdAt', 'fullName', 'note']
                        ],
                        'required' => false,
                        'description' => 'Direction de tri',
                    ])
                ]

            ),
            deserialize: false, // Utilisation du provider pour récupérer les avis
            name: 'list-evaluation',
            provider: ApplicationProvider::class

        ),
        new Post( // Ajouter une demande de complément de demande
            uriTemplate: '/application/{id}/request-complement',
            formats: ['json'],
            inputFormats: ['multipart' => ['multipart/form-data']],
            openapi: new Operation(
                summary: 'Demande de complément',
                description: 'Permet de demander des complément de documents pour une demande en évaluation.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'text' => [
                                        'type' => 'string',
                                        'description' => 'Message de demande de complément à destination du chercheur.',
                                    ],
                                ],
                                'required' => ['text'],
                            ],
                        ],
                    ]),
                    required: true
                )
            ),
            security: "is_granted('ROLE_ADMIN')",
            deserialize: false,
            name: 'post-complement',
            processor: ApplicationProcessor::class
        ),
        new Get(
            // Récupérer la liste des compléments liés à la demande
            uriTemplate: '/application/complement-list',
            openapi: new Operation(
                summary: 'Récupérer la liste des compléments liés à une demande',
                description: 'Cette opération permet de récupérer la liste des compléments liés à une demande.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'id',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                        ],
                        'description' => 'Id de la demande.',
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
                        'description' => 'Filtrage par champs spécifiques : createdByIds, note, dateFrom, dateTo',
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
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['createdAt', 'fullName', 'note']
                        ],
                        'required' => false,
                        'description' => 'Champ de tri',
                    ])
                ]
            ),
            deserialize: false, // Utilisation du provider pour récupérer les compléments
            name: 'list-complement',
            provider: ApplicationProvider::class
        ),
        new Get( // Récupérer la détails d'évaluation d'un expert
            uriTemplate: 'application/export-csv',
            formats: ['json'],
            openapi: new Operation(
                summary: "Exporter la liste des applications au format CSV",
                description: "Cette opération permet d\'exporter la liste des applications.",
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
                        'description' => 'Filtrage par champs spécifiques : title, lastname, acronym, dbName, cohortName,dateStart, dateEnd, status',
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
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'firstname', 'lastname', 'acronym', 'title', 'createdAt']
                        ],
                        'required' => false,
                        'description' => 'Direction de tri',
                    ])
                ]

            ),
            name: 'admin-export-application',
            provider: ApplicationProvider::class
        ),

        new Get(
            // Récupérer la dernière demande de complément
            uriTemplate: '/application/{id}/last-complement',
            openapi: new Operation(
                summary: 'Récupérer la dernière demande de complément',
                description: 'Cette opération permet de récupérer la dernière demande de complément liée à une demande.',
            ),
            security: "is_granted('ROLE_RESEARCHER') or is_granted('ROLE_ADMIN')", // Utilisation du provider pour récupérer les compléments
            deserialize: false,
            name: 'last-complement',
            provider: ApplicationProvider::class
        ),
        new Post( // Mettre demande en éligibilité
            uriTemplate: '/application/{id}/eligibility',
            formats: ['json'],
            openapi: new Operation(
                summary: "Étude de l'éligibilité",
                description: "Cette opération permet d'envoyer un email aux chercheurs et de marquer la demande comme éligible ou non.",
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'is_eligible' => ['type' => 'boolean', 'description' => "Indique si la demande est eligible ou non."],
                                    'note' => ['type' => 'string', 'description' => "Note ajoutée par l'admin concernant l'étude de l'éligibilité."],
                                ],
                                'required' => ['is_eligible', 'note']
                            ]
                        ]
                    ])
                ),
            ),
            security: "is_granted('ROLE_ADMIN')",
            deserialize: false, //gére manuellement le request
            name: 'eligibility-study',
            processor: ApplicationProcessor::class
        ),
        new Post( // envoyer demande pour évaluation
            uriTemplate: '/application/{id}/send-to-evaluation',
            formats: ['json'],
            openapi: new Operation(
                summary: "Passer à l'évaluation",
                description: "Cette opération permet de passer une demande directement à l'évaluation sans passer par l'étape d'instruction.",
                requestBody: new RequestBody(
                    description: 'Aucun contenu attendu',
                    content: null, // vide = pas de request body affiché
                    required: false
                ),
            ),
            security: "is_granted('ROLE_ADMIN')",
            deserialize: false, //gére manuellement le request
            name: 'send-to-evaluation',
            processor: ApplicationProcessor::class
        ),
        new Get( // Récupérer les détails de la demande
            uriTemplate: 'application/{id}/detail',
            openapi: new Operation(
                summary: 'Récupérer les détails de la demande',
                description: 'Cette opération permet de récupérer les détails de la demande.',
                parameters: [
                    new Parameter(
                        name: 'compact',
                        in: 'query',
                        description: "'true' indique que l’appel API va retourner un ensemble réduit d’informations de données de la demande",
                        required: false,
                        schema: ['type' => 'boolean']
                    )
                ]
            ),
            input: false,
            deserialize: false,
            name: 'application-details',
            provider: ApplicationProvider::class
        ),
        new Post( // Ajout / modification de la demande
            uriTemplate: '/application/upsert',
            formats: ['json'],
            inputFormats: ['multipart' => ['multipart/form-data']],
            openapi: new Operation(
                summary: "Ajouter ou modifier une demande",
                description: "Cette opération permet d’ajouter ou de modifier une demande, avec des publications et des fichiers joints dynamiques.",
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'id' => ['type' => 'integer', 'description' => "ID de la demande (si modification)"],
                                    'is_draft' => ['type' => 'boolean', 'description' => "Demnade brouillon ou non"],
                                    'publications' => [
                                        'type' => 'string',
                                        'description' => "Liste JSON des publications. Chaque publication peut avoir un fichier joint nommé document_ref"
                                    ],
                                    'document_variables_interest_file' => ['type' => 'string', 'format' => 'binary', 'description' => "Fichier joint pour la publication variables_interest_file"],
                                    'document_duplicate_variables_interest_file' => ['type' => 'integer', 'description' => "l'id du document à dupliquer pou la publication variables_interest_file"]

                                ],
                                'required' => ['publications']
                            ]
                        ]
                    ])
                )
            ),
            deserialize: false,
            name: 'upsert-application',
            processor: ApplicationProcessor::class
        ),
        new Get(
            uriTemplate: '/application/{id}/export-pdf',
            openapi: new Operation(
                summary: 'Exporter la demande en pdf',
                description: 'Cette opération permet de exporter la demande.',
            ),
            deserialize: false,
            name: 'export-application-pdf',
            provider: ApplicationProvider::class
        ),
        new GetCollection(
            uriTemplate: '/application/{id}/messages',
            formats: ['json'],
            openapi: new Operation(
                summary: "Récupérer la liste des messages d'une demande",
                description: "Cette opération permet de récupérer la liste des messages d'une demande avec option de filtrage par date",
                parameters: [
                    new Parameter(
                        name: 'since',
                        in: 'query',
                        description: 'Filtrer les messages créés après cette date (format ISO 8601)',
                        required: false,
                        schema: ['type' => 'string', 'format' => 'date-time']
                    )
                ]
            ),
            paginationEnabled: false,
            name: 'application-messages-list',
            provider: ApplicationProvider::class
        ),
        new Post( // Ajout commentaire lié à un champ de la demande
            uriTemplate: '/application/comment/add',
            formats: ['json'],
            inputFormats: ['multipart' => ['multipart/form-data']],
            openapi: new Operation(
                summary: "Ajouter commentaire par champ du formulaire de la demande",
                description: "Cette opération permet d’ajouter un commentaire par champ du formulaire de la demande.",
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'applicationId' => ['type' => 'integer', 'description' => "ID de la demande"],
                                    'reference' => ['type' => 'string', 'description' => "Référence du champ"],
                                    'fieldType' => ['type' => 'string', 'description' => "Type du champ"],
                                    'fieldValue' => ['type' => 'string', 'description' => "Contenu du commentaire"],
                                ],
                                'required' => ['applicationId', 'reference', 'fieldValue']
                            ]
                        ]
                    ])
                )
            ),
            deserialize: false,
            name: 'add-comment',
            processor: ApplicationProcessor::class
        ),
        new Post( // Envoie de l'ensemble des commentaires
            uriTemplate: '/application/send-comments',
            formats: ['json'],
            inputFormats: ['multipart' => ['multipart/form-data']],
            openapi: new Operation(
                summary: "valider l'envoie des commentaires avec les emails associés",
                description: "Cette opération permet .",
                parameters: [
                new Parameter(
                    name: 'applicationId',
                    in: 'query',
                    description: 'Identifiant de la publication de type commentaire.',
                    required: false,
                    schema: ['type' => 'integer']
                ),
            ],
            ),
            deserialize: false,
            input: false,
            name: 'send-comments',
            processor: ApplicationProcessor::class
        ),
        new Post( // Liste des messages
            uriTemplate: '/application/{id}/messages',
            formats: ['json'],
            inputFormats: ['multipart' => ['multipart/form-data']],
            openapi: new Operation(
                summary: 'Sauvegarder un message',
                description: 'Sauvegarde un message avec son contenu et éventuellement un ou plusieurs fichiers associés.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'content' => [
                                        'type' => 'string',
                                        'description' => 'Contenu textuel du message'
                                    ],
                                    'document' => ['type' => 'string', 'format' => 'binary', 'description' => "Fichier joint"],
                                    'document_2' => ['type' => 'string', 'format' => 'binary', 'description' => "Fichier joint"],
                                    'document_n' => ['type' => 'string', 'format' => 'binary', 'description' => "Fichier joint "]
                                ],
                                'required' => ['content']
                            ]
                        ]
                    ])
                ),
                parameters: [
                    new Parameter(
                        name: 'profileId',
                        in: 'query',
                        description: 'Identifiant du profil.',
                        required: true,
                        schema: ['type' => 'integer']
                    ),
                ],
            ),
            deserialize: false,
            name: 'message-add',
            processor: MessageProcessor::class
        ),
        new Post( // Résoudre un commentaire
            uriTemplate: '/application/{id}/comment/resolve',
            openapi: new Operation(
                summary: "Résoudre un commentaire",
                description: "Cette opération permet résoudre la totalité des commentaires par référence ou un seul commentaire par son identifiant.",
                parameters: [
                    new Parameter(
                        name: 'reference',
                        in: 'query',
                        description: 'Référence du champ.',
                        required: false,
                        schema: ['type' => 'string']
                    ),
                    new Parameter(
                        name: 'commentId',
                        in: 'query',
                        description: 'Identifiant de la publication de type commentaire.',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                ],
            ),
            input: false,
            deserialize: false,
            name: 'resolve-comment',
            processor: ApplicationProcessor::class
        ),
        new Post( // Mettre demande en données transmises
            uriTemplate: '/applications/{id}/confirm-data-transmission',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Confirme la transmission des données',
                description: 'Permet au data manager (intervenant) de marquer une demande comme "Données transmises" et d’enregistrer la date.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'transmitteDataAt' => [
                                        'type' => 'string',
                                        'format' => 'date-time',
                                        'description' => 'Date de transmission des données (format ISO 8601)'
                                    ],
                                ],
                                'required' => ['transmittedDataAt']
                            ]
                        ]
                    ])
                )
            ),

            security: "is_granted('ROLE_OPERATOR')",
            deserialize: true,
            name: 'confirm-data-transmission',
            processor: ApplicationProcessor::class
        ),
        new Delete(
            uriTemplate: '/application/{id}/delete',
            formats: 'json',
            description: 'Cette opération permet de supprimer une application par son initiateur.',
            deserialize: false,
            name: 'delete-application',
            processor: ApplicationProcessor::class
        ),
    ]

)]
#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
class Application
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var Collection<int, Theme>
     */
    #[ORM\ManyToMany(targetEntity: Theme::class, inversedBy: 'applications')]
    private Collection $themes;

    /**
     * @var Collection<int, Activity>
     */
    #[ORM\OneToMany(targetEntity: Activity::class, mappedBy: 'application')]
    private Collection $activities;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    private ?Database $cohortDatabase = null;


    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'application')]
    private Collection $messages;

    /**
     * @var Collection<int, Publication>
     */
    #[ORM\OneToMany(targetEntity: Publication::class, mappedBy: 'application',  cascade: ['persist', 'remove'],  orphanRemoval: true)]
    private Collection $publications;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    #[ORM\JoinColumn(nullable: true)]
    private ?ApplicationStatus $applicationStatus= null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $submissionDate = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $acronym = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    private ?ApplicationStep $step = null;

    #[ORM\Column(nullable: true)]
    private ?bool $eligible = false;

    /**
     * @var Collection<int, DataCategory>
     */
    #[ORM\ManyToMany(targetEntity: DataCategory::class, inversedBy: 'applications')]
    private Collection $dataCategories;

    #[ORM\Column(nullable: true)]
    private ?bool $draft = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $transmittedDataDate = null;

    #[ORM\ManyToOne(cascade: ['persist'], inversedBy: 'applications')]
    private ?UserProfile $researcher = null;

    /**
     * @var Collection<int, UserProfileMessage>
     */
    #[ORM\OneToMany(targetEntity: UserProfileMessage::class, mappedBy: 'application')]
    private Collection $userProfileMessages;

    public function __construct()
    {
        $this->themes = new ArrayCollection();
        $this->activities = new ArrayCollection();
        $this->messages = new ArrayCollection();
        $this->publications = new ArrayCollection();
        $this->dataCategories = new ArrayCollection();
        $this->userProfileMessages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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
        }

        return $this;
    }

    public function removeTheme(Theme $theme): static
    {
        $this->themes->removeElement($theme);

        return $this;
    }


    /**
     * @return Collection<int, Activity>
     */
    public function getActivities(): Collection
    {
        return $this->activities;
    }

    public function addActivity(Activity $activity): static
    {
        if (!$this->activities->contains($activity)) {
            $this->activities->add($activity);
            $activity->setApplication($this);
        }

        return $this;
    }

    public function removeActivity(Activity $activity): static
    {
        if ($this->activities->removeElement($activity)) {
            // set the owning side to null (unless already changed)
            if ($activity->getApplication() === $this) {
                $activity->setApplication(null);
            }
        }

        return $this;
    }

    public function getCohortDatabase(): ?Database
    {
        return $this->cohortDatabase;
    }

    public function setCohortDatabase(?Database $cohortDatabase): static
    {
        $this->cohortDatabase = $cohortDatabase;

        return $this;
    }


    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): static
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setApplication($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getApplication() === $this) {
                $message->setApplication(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Publication>
     */
    public function getPublications(): Collection
    {
        return $this->publications;
    }

    public function addPublication(Publication $publication): static
    {
        if (!$this->publications->contains($publication)) {
            $this->publications->add($publication);
            $publication->setApplication($this);
        }

        return $this;
    }

    public function removePublication(Publication $publication): static
    {
        if ($this->publications->removeElement($publication)) {
            // set the owning side to null (unless already changed)
            if ($publication->getApplication() === $this) {
                $publication->setApplication(null);
            }
        }

        return $this;
    }

    public function getApplicationStatus(): ?ApplicationStatus
    {
        return $this->applicationStatus;
    }

    public function setApplicationStatus(?ApplicationStatus $applicationStatus): static
    {
        $this->applicationStatus = $applicationStatus;

        return $this;
    }

    public function getSubmissionDate(): ?\DateTimeImmutable
    {
        return $this->submissionDate;
    }

    public function setSubmissionDate(?\DateTimeImmutable $submissionDate): static
    {
        $this->submissionDate = $submissionDate;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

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

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getStep(): ?ApplicationStep
    {
        return $this->step;
    }

    public function setStep(?ApplicationStep $step): static
    {
        $this->step = $step;

        return $this;
    }

    public function isEligible(): ?bool
    {
        return $this->eligible;
    }

    public function setEligible(?bool $eligible): static
    {
        $this->eligible = $eligible;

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
        }

        return $this;
    }

    public function removeDataCategory(DataCategory $dataCategory): static
    {
        $this->dataCategories->removeElement($dataCategory);

        return $this;
    }

    public function isDraft(): ?bool
    {
        return $this->draft;
    }

    public function setDraft(?bool $draft): static
    {
        $this->draft = $draft;

        return $this;
    }

    public function getTransmittedDataDate(): ?\DateTimeImmutable
    {
        return $this->transmittedDataDate;
    }

    public function setTransmittedDataDate(?\DateTimeImmutable $transmittedDataDate): static
    {
        $this->transmittedDataDate = $transmittedDataDate;

        return $this;
    }

    public function getResearcher(): ?UserProfile
    {
        return $this->researcher;
    }

    public function setResearcher(?UserProfile $researcher): static
    {
        $this->researcher = $researcher;

        return $this;
    }

    /**
     * @return Collection<int, UserProfileMessage>
     */
    public function getUserProfileMessages(): Collection
    {
        return $this->userProfileMessages;
    }

    public function addUserProfileMessage(UserProfileMessage $userProfileMessage): static
    {
        if (!$this->userProfileMessages->contains($userProfileMessage)) {
            $this->userProfileMessages->add($userProfileMessage);
            $userProfileMessage->setApplication($this);
        }

        return $this;
    }

    public function removeUserProfileMessage(UserProfileMessage $userProfileMessage): static
    {
        if ($this->userProfileMessages->removeElement($userProfileMessage)) {
            // set the owning side to null (unless already changed)
            if ($userProfileMessage->getApplication() === $this) {
                $userProfileMessage->setApplication(null);
            }
        }

        return $this;
    }
}

