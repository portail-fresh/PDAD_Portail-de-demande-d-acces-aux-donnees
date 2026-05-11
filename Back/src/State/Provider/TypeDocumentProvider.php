<?php

namespace App\State\Provider;


use App\Repository\TypeDocumentRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use App\Service\GlobalService;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\DBAL\Exception;
use Symfony\Contracts\Translation\TranslatorInterface;


class TypeDocumentProvider implements ProviderInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly GlobalService           $globalService,
        private readonly TypeDocumentRepository  $typeDocumentRepository,
        private readonly TranslatorInterface     $translator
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

            case 'list-type-documents':
                $result = $this->provideTypeDocuments($request);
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
     * Liste des types documents paginés.
     */
    public function provideTypeDocuments(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            $cohortId =  $request->get('cohortId');
            // Déterminer si on retourne une liste compacte ou détaillée
            $isCompact = $request->query->get('compact') === 'true';
            $allDocumentTypes = filter_var( $request->query->get('allDocumentTypes', false),FILTER_VALIDATE_BOOLEAN);

            if ($isCompact) {
                $types = $this->typeDocumentRepository->getTypeDocumentsCompactList($cohortId, $allDocumentTypes);
            } else {
                // Construire un tableau des parametres
                $parameters = [
                    'currentUser' => $currentUser,
                    'direction' => $request->get('direction', 'DESC'),
                    'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                    'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                    'orderBy' => $request->get('orderBy', 'id'),
                    'search' => $request->get('search', []),
                    'cohortId' => $cohortId,
                ];

                $types = $this->typeDocumentRepository->getTypes($parameters);
            }



            // Retourner les informations des types documents sous forme de réponse JSON
            return new JsonResponse($types, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
