<?php

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\DataCategoryRepository;
use App\Service\GlobalService;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;


final class DataCategoryProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack              $requestStack,
        private readonly Security                  $security,
        private readonly GlobalService             $globalService,
        private readonly TranslatorInterface       $translator,
        private readonly DataCategoryRepository    $dataCategoryRepository,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $result = [];
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();

        // Traitement pour chaque opération
        switch ($operationName) {
            case 'dataCategory-list':
                $result = $request->get('compact') === 'true' ? $this->provideDataCategoriesCompactList($request) :  $this->provideDataCategoriesFullList($request);
                break;

            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }

        return $result;
    }

    
    /**
     * Cette fonction permet de récupérer la liste détaillée des catégories de données
     * @param Request $request
     * @return JsonResponse
     */
    public function provideDataCategoriesFullList(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // 1. Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Construire un tableau des paramètres
            $parameters = [
                'currentUser' => $currentUser,
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
                'cohortId' => $request->get('cohortId'),
            ];


            $dataCategories = $this->dataCategoryRepository->getDataCategoryFullList($parameters);

            // Retourner les informations des catégories de données sous forme de réponse JSON
            return new JsonResponse($dataCategories, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Liste des commité utilisé
     * @return JsonResponse
     */
    public function provideDataCategoriesCompactList(Request $request): JsonResponse
    {
        try {

            $params = [
                "cohortId" => $request->get('cohortId') ?? null,
                "databaseId" =>   $request->get('databaseId') ?? null
            ];

            // Appel au repository pour récupérer les catégories de données
            $list = $this->dataCategoryRepository->getDataCategoryCompactList($params);

            // Retour des données sous forme de réponse JSON
            return new JsonResponse($list, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs inattendues
            return new JsonResponse(
                ['message' => $this->translator->trans('global.catch_exeption') . $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
