<?php

namespace App\State\Provider;

use App\Repository\AffiliatedStructureRepository;
use App\Service\GlobalService;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class AffiliatedStructureProvider implements ProviderInterface
{
    public function __construct(
        private readonly RequestStack                     $requestStack,
        private readonly GlobalService                    $globalService,
        private readonly Security                         $security,
        private readonly AffiliatedStructureRepository    $affiliatedStructureRepository,
        private TranslatorInterface $translator
    ) {}

    /**
     * Cette méthode sera appelée par API Platform
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        switch ($operation->getName()) {
            case 'list':
                return $request->get('compact') === 'true'
                    ? $this->getAffiliatedStructuresCompact()
                    : $this->getAffiliatedStructures($request);

            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }
    }

    /**
     * Retourne la liste des structures de rattachements version compacte id et name seulement
     * @return JsonResponse
     */
    public function getAffiliatedStructuresCompact(): JsonResponse
    {
        try {

            // Récupération des structures de rattachement
            $affiliatedStructure = $this->affiliatedStructureRepository->getAffiliatedStructureCompactList();

            // Retourner les données normalisées dans une réponse JSON
            return new JsonResponse($affiliatedStructure, Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Retourne la liste des structures de rattachements
     * @param Request $request
     * @return JsonResponse
     */
    public function getAffiliatedStructures(Request $request): JsonResponse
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

            // Construire un tableau des parametres
            $parameters = [
                'currentUser' => $currentUser,
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
            ];


            $affiliatedStructures = $this->affiliatedStructureRepository->getAffiliatedStructureList($parameters);

            // Retourner les informations des structures sous forme de réponse JSON
            return new JsonResponse($affiliatedStructures, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
