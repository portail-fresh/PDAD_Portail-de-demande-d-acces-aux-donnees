<?php

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\CommitteeRepository;
use App\Service\GlobalService;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;


final class CommitteeProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack           $requestStack,
        private readonly GlobalService          $globalService,
        private readonly CommitteeRepository    $committeeRepository,
        private readonly TranslatorInterface $translator
) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $result = [];
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();

        // Traitement pour chaque opération
        switch ($operationName) {
            case 'committee-list':
                $result = $request->get('compact') === 'true' ? $this->provideAllCommittees($request) :  $this->provideCommittees($request);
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
     * Method provideCommittees
     * @param Request $request
     * @return JsonResponse
     */
    public function provideCommittees(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Construire un tableau des parametres
            $parameters = [
                'cohortId' => $request->get('cohortId'),
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
            ];


            $committees = $this->committeeRepository->getCommitteeList($parameters);

            // Retourner les informations des comités sous forme de réponse JSON
            return new JsonResponse($committees, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Liste des commités utilisés
     * @return JsonResponse
     */
    public function provideAllCommittees(Request $request): JsonResponse
    {
        try {

            $cohortId = $request->get('cohortId') ?? null;

            // Appel au repository pour récupérer les groupes
            $list = $this->committeeRepository->getAllCommittee($cohortId);

            // Retour des données sous forme de réponse JSON
            return new JsonResponse($list, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs inattendues
            return new JsonResponse(
                ['message' => $this->translator->trans('global.catch_exeption'). $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
