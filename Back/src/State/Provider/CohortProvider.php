<?php

namespace App\State\Provider;

use App\Enum\UserRoleEnum;
use Doctrine\DBAL\Exception;
use App\Service\DocumentService;
use ApiPlatform\Metadata\Operation;
use App\Repository\CohortRepository;
use App\DBAL\Types\DocumentContextType;
use ApiPlatform\State\ProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;


final class CohortProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack        $requestStack,
        private readonly Security            $security,
        private readonly CohortRepository    $cohortRepository,
        private readonly TranslatorInterface $translator,
        private readonly DocumentService     $documentService
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Traitement pour chaque opération
        switch ($operation->getName()) {
            case 'list-cohorts':
                return $request->get('compact') === 'true'
                    ? $this->provideCohortsCompact()
                    : $this->provideCohorts($request);
            case 'cohort-detail':
                return $this->provideCohortDetail($request);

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
     * Retourne la liste des cohortes
     * @param Request $request
     * @return JsonResponse
     */
    public function provideCohorts(Request $request): JsonResponse
    {
        try {

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();

            // Construire un tableau des parametres
            $parameters = [
                'currentUser' => $currentUser ?? null,
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
                'myCohorts' => filter_var($request->query->get('myCohorts', 'false'), FILTER_VALIDATE_BOOLEAN),
            ];

            $cohorts = $this->cohortRepository->getCohortsList($parameters);

            // Retourner les informations des cohortes sous forme de réponse JSON
            return new JsonResponse($cohorts, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Retourne la liste des cohortes version compacte id et name seulement
     * @return JsonResponse
     */
    public function provideCohortsCompact(): JsonResponse
    {
        try {
             
            // Appel au repository pour récupérer les catégories de données
            $list = $this->cohortRepository->getCohortsCompactList();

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

    public function provideCohortDetail($request): JsonResponse
    {
        try {
            // Cette Api est accessible sans authentification
            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();

            $id = $request->get('id');
            if (!$id) {
                return new JsonResponse(['error' => $this->translator->trans('param_missing.id')], JsonResponse::HTTP_BAD_REQUEST);
            }

            $cohort = $this->cohortRepository->find($id);

            if (!$cohort) {
                return new JsonResponse(['error' =>  $this->translator->trans('global.cohort_not_found')], JsonResponse::HTTP_NOT_FOUND);
            }

            // Transformation des cohortDatabases
            $databases = [];
            foreach ($cohort->getCohortDatabases() as $db) {
                $databases[] = [
                    'id' => $db->getBase()->getId(),
                    'name' => $db->getBase()->getName(),
                    'createdAt' => $db->getBase()->getCreatedAt()->format('Y-m-d H:i:s'),
                    'description' => $db->getBase()->getDescription() ?? null,
                ];
            }

            // Transformation des thèmes liés
            $themes = [];
            foreach ($cohort->getThemes() as $theme) {
                if (!$theme->isArchived()) {
                    $themes[] = [
                        'id' => $theme->getId(),
                        'name' => $theme->getName(),
                        'description' => $theme->getDescription(),
                    ];
                }
            }

            // Transformation des administrateurs liés
            $administrators = [];
            $currentUserRoles = [];
            foreach ($cohort->getUserProfiles() as $profile) {
                if ($profile->getRole() === UserRoleEnum::ROLE_ADMIN && !$profile->isArchived()) {
                    $user = $profile->getUser();
                    if ($user) {
                        $administrators[] = [
                            'id' => $user->getId(),
                            'firstname' => $user->getFirstname(),
                            'lastname' => $user->getLastname(),
                            'email' => $user->getEmail(),
                        ];
                    }
                }
                if ($currentUser && $profile->getUser() == $currentUser && !$profile->isArchived()) {
                    $currentUserRoles[] = $profile->getRole();
                }
            }

            // un cohort a un seul document de context "cohorte" (image de la cohorte)
            $filteredDcouments = $cohort->getDocuments()->filter(function ($document) {
                return $document->getContext() === DocumentContextType::COHORT;
            });
            $cohortImage = $filteredDcouments->isEmpty() ? null : $filteredDcouments->last();


            $cohort = [
                'id' => $cohort->getId(),
                'name' => $cohort->getName(),
                'createdAt' => $cohort->getCreatedAt()?->format('Y-m-d H:i:s'),
                'responsable' => $cohort->getResponsable(),
                'WebSite' => $cohort->getWebSite(),
                'description' => $cohort->getDescription(),
                'acronym' => $cohort->getAcronym(),
                'isArchived' => $cohort->isArchived(),
                'databases' => $databases,
                'themes' => $themes,
                'administrators' => $administrators,
                'filenamePath' => $this->documentService->getDocumentPath(DocumentContextType::COHORT, $cohortImage?->getFilename()),
                'originFileName' => $cohortImage?->getOriginFileName(),
                'cohortCurrentUserRoles' => $currentUserRoles
            ];


            // Retourner les informations des cohortes sous forme de réponse JSON
            return new JsonResponse($cohort, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
