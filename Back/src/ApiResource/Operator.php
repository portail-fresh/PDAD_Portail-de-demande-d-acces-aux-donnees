<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Provider\OperatorProvider;
use App\State\Processor\OperatorProcessor;


#[
    ApiResource(
        operations: [
            new Post( // Ajout de nouveau utilisateur intervenant
                uriTemplate: '/operator/upsert',
                formats: ['json'],
                openapi: new Operation(
                    summary: 'Ajout ou modification intervenant',
                    description: 'Cette opération permet de créer un nouveau compte utilisateur ainsi que son profil intervenant.',
                    parameters: [
                        new Parameter(
                            name: 'id',
                            in: 'query',
                            description: 'Id de l\'intervenant.',
                            required: false,
                            schema: [
                                'type' => 'integer',
                            ],
                        ),
                    ],
                    requestBody: new RequestBody(
                        content: new \ArrayObject([
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'cohortId' => [
                                            'type' => 'integer',
                                            'description' => 'L\'id du cohorte.',
                                        ],
                                        'email' => [
                                            'type' => 'string',
                                            'format' => 'email',
                                            'description' => 'Email de l\'utilisateur.',
                                        ],
                                        'firstname' => [
                                            'type' => 'string',
                                            'description' => 'Prénom du membre.',
                                        ],
                                        'lastname' => [
                                            'type' => 'string',
                                            'description' => 'Nom du membre.',
                                        ],
                                        'committeeIds' => [
                                            'type' => 'array',
                                            'description' => 'liste des identifiants des comités.',
                                        ],
                                        'affiliatedStructureIds' => [
                                            'type' => 'array',
                                            'description' => "liste des identifiants des structures de rattachements.",
                                        ]
                                    ],
                                    'required' => ['email', 'firstname', 'lastname', 'cohortId'],
                                ],
                            ],
                        ])
                    )
                ),
                deserialize: false,
                name: 'edit-operator',
                processor: OperatorProcessor::class,
            ),
            new Post(
                uriTemplate: '/operator/{id}/archive',
                openapi: new Operation(
                    summary: 'Archiver un intervenant',
                    description: 'Cette opération permet d\'archiver un intervenant.',

                ),
                security: "is_granted('ROLE_ADMIN')",
                input: false, // Ceci supprime la charge utile par défaut
                deserialize: false,
                name: 'archive-operator',
                processor: OperatorProcessor::class
            ),
            new Post( // Affectation intervenant à une ou plusieurs comités
                uriTemplate: '/operator/{id}/affect-to-committee',
                openapi: new Operation(
                    summary: 'Affectation intervenant à une ou plusieurs comités',
                    description: 'Cette opération permet d\'affecter intervenant à une ou plusieurs comités.',
                    requestBody: new RequestBody(
                        content: new \ArrayObject([
                            'application/json' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'committeeIds' => [
                                            'type' => 'array',
                                            'description' => 'liste des identifiants des comités.',
                                        ],
                                    ],
                                    'required' => ['committeeIds', 'userProfileId'],
                                ],
                            ],
                        ])
                    )
                ),
                deserialize: false,
                name: 'affect-to-committee',
                processor: OperatorProcessor::class
            ),
            new GetCollection(
                uriTemplate: '/operator/list',
                formats: ['json'],
                openapi: new Operation(
                    summary: 'Récupérer la liste des intervenants',
                    description: 'Cette opération permet de récupérer la liste des intervenants.',
                    parameters: [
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
                                'enum' => ['firstname', 'lastname', 'email'],
                                'default' => 'firstname'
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
                                    'email' => ['type' => 'string', 'description' => 'Filtrer par adresse email'],
                                    'firstname' => ['type' => 'string', 'description' => 'Filtrer par prénom'],
                                    'lastname' => ['type' => 'string', 'description' => 'Filtrer par nom'],
                                    'affiliatedStructuresIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer'],
                                        'description' => 'IDs des structures de rattachement'
                                    ],
                                    'committeesIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer'],
                                        'description' => 'IDs des commités'
                                    ]
                                ]
                            ],
                            style: 'deepObject',
                            explode: true
                        ),
                        new Parameter(
                            name: 'cohortId',
                            in: 'query',
                            description: 'Id du cohorte',
                            required: true,
                            schema: ['type' => 'integer']
                        ),
                        new Parameter(
                            name: 'compact',
                            in: 'query',
                            description: "'true' indique que on récupere la liste optimale des utilisateurs",
                            required: false,
                            schema: ['type' => 'boolean']
                        )
                    ]
                ),
                paginationEnabled: false,
                security: "is_granted('ROLE_ADMIN')",
                name: 'operator-list',
                provider: OperatorProvider::class
            )
        ]
    )
]

class Operator {}
