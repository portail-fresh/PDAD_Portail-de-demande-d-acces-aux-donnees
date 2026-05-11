<?php

namespace App\State\Provider;

use Symfony\Component\HttpFoundation\JsonResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\OperatorRepository;
use App\Repository\UserProfileRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use App\Service\GlobalService;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;


class OperatorProvider implements ProviderInterface
{
    public function __construct(
        private readonly UserProfileRepository  $userProfileRepository,
        private readonly RequestStack           $requestStack,
        private readonly GlobalService          $globalService,
        private readonly Security               $security,
        private readonly TranslatorInterface    $translator
    ) {}

    /**
     * Cette méthode sera appelée par API Platform
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $result = [];
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();

        // Traitement pour chaque opération
        switch ($operationName) {

            case 'operator-list':
                $result = $this->provideOperators($request);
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
     * Liste des intervenants paginés.
     */
    public function provideOperators(Request $request): JsonResponse
    {
        try {

            // Vérification du token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            $cohortId = $request->query->get('cohortId');
            if (!$cohortId) {
                return new JsonResponse(['message' => $this->translator->trans('cohort.cohort_id_required')], Response::HTTP_BAD_REQUEST);
            }

            // Déterminer si on retourne une liste compacte ou détaillée
            $isCompact = $request->query->get('compact') === 'true';
            if ($isCompact) {
                $operators =  $this->userProfileRepository->getOperatorsCompactList($cohortId);
            } else {
                //Paramètres de tri valides
                $orderBy = $request->get('orderBy', 'createdAt'); // Valeur par défaut 'createdAt'
                $orderDirection = strtoupper($request->get('direction', 'DESC'));  // Valeur par défaut 'DESC'
                $nbPage = $request->get('nbPage') ? (int)$request->get('nbPage') : null;
                $itemsPerPage = $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null;
                $search = $request->query->all('search'); // Extrait tous les sous-paramètres "search"

                // Validations
                $validOrderFields = ['firstname', 'lastname', 'email', 'createdAt'];
                $validDirections = ['ASC', 'DESC'];

                if (!in_array($orderBy, $validOrderFields, true)) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('param_invalid.order_by')],
                        Response::HTTP_BAD_REQUEST
                    );
                }

                if (!in_array($orderDirection, $validDirections, true)) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('param_invalid.direction')],
                        Response::HTTP_BAD_REQUEST
                    );
                }

                // Construction des paramètres
                $parameters = [
                    'orderBy' => $orderBy,
                    'orderDirection' => $orderDirection,
                    'nbPage' => $nbPage,
                    'itemsPerPage' => $itemsPerPage,
                    'search' => $search,
                    'cohortId' => $cohortId
                ];


                // Appel au repository pour récupérer les intervenants paginés
                $operators = $this->userProfileRepository->getOperatorList($parameters);
            }

            // Retourner les informations des intervenatnts sous forme de réponse JSON
            return new JsonResponse($operators, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
