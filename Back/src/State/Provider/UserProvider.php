<?php

namespace App\State\Provider;

use App\Entity\User;
use ApiPlatform\Metadata\Operation;
use Symfony\Bundle\SecurityBundle\Security;
use App\Service\GlobalService;
use ApiPlatform\State\ProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\DBAL\Types\UserRoleType;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;


final class UserProvider implements ProviderInterface
{

    public function __construct(
        private RequestStack                 $requestStack,
        private Security                     $security,
        private GlobalService                $globalService,
        private EntityManagerInterface  $entityManager,
        private UserRepository  $userRepository,
        private TranslatorInterface $translator


    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();
        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'list-users':
                return $this->provideUsers($request);
            case 'user-details':
                return $this->getUserDetails($request);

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
     * Retourne la liste des utilisateurs
     * @param Request $request
     * @return JsonResponse
     */
    public function provideUsers(Request $request): JsonResponse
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
            $users = $this->userRepository->getUsers($parameters);

            // Retourner les informations des cohortes sous forme de réponse JSON
            return new JsonResponse($users, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


     /**
     * Retourne les détails du user.
     * @param Request $request
     * @return JsonResponse
     */
    public function getUserDetails(Request $request): JsonResponse
    {
        try {
            // Vérifier le token
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }
            // Récupération de l'identifiant de l'application
            $id = $request->get('id') ? intval($request->get('id')) : null;
            if (!$id) {
                return new JsonResponse(['message' => $this->translator->trans('param_missing.id')], Response::HTTP_UNAUTHORIZED);
            }

            // Ajout data des étapes de demande
            $user = $this->entityManager->getRepository(User::class)->find($id);
            if (!$user) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.user_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }
             $cohorts = [];

        foreach ($user->getUserProfiles() as $profile) {
            if ($profile->getCohort() && !$profile->isArchived()) {
                $cohort = $profile->getCohort();
                $cohortId = $cohort->getId();

                // Si la cohorte n'est pas encore ajoutée, on l'initialise
                if (!isset($cohorts[$cohortId])) {
                    $cohorts[$cohortId] = [
                        'id'    => $cohort->getId(),
                        'name'  => $cohort->getName(),
                        'roles' => [],
                    ];
                }

                
                if (!in_array($profile->getRole(), $cohorts[$cohortId]['roles'], true)) {
                    $cohorts[$cohortId]['roles'][] = [
                        'code'  => $profile->getRole()->value,
                        'label' => UserRoleType::getArrayChoices()[$profile->getRole()->value] ?? $profile->getRole()->value,
                    ];
                }
            }
        }

            $data = [
                'id' => $user->getId(),
                'firstname' => $user->getFirstname(),
                'lastname' => $user->getLastname(),
                'email' => $user->getEmail(),
                'isArchived' => (boolean) $user->isArchived(),
                'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
                'updatedAt' => $user->getUpdatedAt()?->format('Y-m-d H:i:s'),
                'cohorts' => $cohorts,
            ];
            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($data, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


}
