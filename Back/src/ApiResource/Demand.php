<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\Provider\DemandProvider;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use phpDocumentor\Reflection\DocBlock\Description;

#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/transform-json',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Ajouter des données dans le JSON selon un id de chercheur',
                description: 'Ajouter des données selon une référence dans le JSON qui correspond à un chercheur.',
                parameters: [
                    new Parameter(
                        name: 'userId',
                        in: 'query',
                        description: 'Id du chercheur',
                        required: true,
                        schema: ['type' => 'integer']
                    ),
                ]
            ),
            name: 'transform-json',
            provider: DemandProvider::class,
        ),
    ]
)]
class Demand
{

}


