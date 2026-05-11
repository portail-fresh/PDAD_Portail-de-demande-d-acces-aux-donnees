<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Provider\AdministratorProvider;
use App\State\Processor\AdministratorProcessor;


#[ApiResource(
    operations: [
        new GetCollection( // Récupérer la liste des administrateurs
            uriTemplate: '/administrator/list',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer la liste des administrateurs',
                description: 'Cette opération permet de récupérer la liste des administrateurs d\.',
                parameters: [
                    new Parameter(
                        name: 'nbPage',
                        in: 'query',
                        required: false,
                        schema: [
                            'type' => 'integer',
                            'description' => 'Numéro de page pour la pagination.'
                        ]
                    ),
                    new Parameter(
                        name: 'itemsPerPage',
                        in: 'query',
                        required: false,
                        schema: [
                            'type' => 'integer',
                            'description' => 'Nombre d’éléments par page.'
                        ]
                    ),
                    new Parameter(
                        name: 'search',
                        in: 'query',
                        description: 'Filtrage par champs spécifiques : firstname, lastname, email, dbIds',
                        required: false,
                        schema: [
                            'type' => 'object',
                            'additionalProperties' => ['type' => 'string'],
                        ],
                        style: 'deepObject',
                        explode: true,
                    ),
                    new Parameter(
                        name: 'orderBy',
                        in: 'query',
                        description: 'Direction de tri',
                        required: false,
                        schema: [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'firstname', 'lastname', 'createdAt']
                        ],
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
                        ],
                    ),
                    new Parameter(
                        name: 'compact',
                        in: 'query',
                        description: "'true' indique que on récupere la liste optimale des utilisateurs",
                        required: false,
                        schema: ['type' => 'boolean']
                    ),
                ]
            ),
            paginationEnabled: false,
            deserialize: false, // Utilisation du provider pour récupérer les administrateurs
            name: 'administrators-list',
            provider: AdministratorProvider::class
        ),
        new Post( // Ajout ou modification d'un administrateur
            uriTemplate: '/administrator/upsert',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Ajout ou modification d\'un administrateur',
                description: 'Cette opération permet de créer ou modifier une instance administrateur.',
                parameters: [
                    new Parameter(
                        name: 'id',
                        in: 'query',
                        description: 'Id de l\'utilisateur.',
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
                                    'email' => [
                                        'type' => 'string',
                                        'format' => 'email',
                                        'description' => 'Email de l\'utilisateur.',
                                    ],
                                    'firstname' => [
                                        'type' => 'string',
                                        'description' => 'Prénom de l\utilisateur.',
                                    ],
                                    'lastname' => [
                                        'type' => 'string',
                                        'description' => 'Nom de l\utilisateur.',
                                    ],
                                    'cohortIds' => [
                                        'type' => 'array',
                                        'description' => 'Ids de cohortes affectés.',
                                    ],
                                ],
                                'required' => ['firstname', 'lastname', 'email'],
                            ],
                        ],
                    ])
                )
            ),
            security: "is_granted('ROLE_SUPERADMIN') or is_granted('ROLE_ADMIN')",
            read: false,
            deserialize: false,
            name: 'edit-administrator',
            processor: AdministratorProcessor::class
        ),
        new Post(
            uriTemplate: '/administrator/{id}/archive',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Archiver un administrateur',
                description: 'Cette opération permet d\'archiver un administrateur.',
            ),
            security: "is_granted('ROLE_SUPERADMIN') or is_granted('ROLE_ADMIN')",
            input: false,
            deserialize: false,
            name: 'archive-administrator',
            processor: AdministratorProcessor::class
        ),
    ]
)]

class Administrator {}
