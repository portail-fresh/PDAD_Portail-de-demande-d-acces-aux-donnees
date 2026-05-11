<?php

namespace App\State\Processor;

use App\Entity\Cohort;
use App\Entity\Committee;
use App\Enum\UserRoleEnum;
use App\Entity\UserProfile;
use App\Service\UserService;
use App\Service\GlobalService;
use App\Repository\UserRepository;
use ApiPlatform\Metadata\Operation;
use App\Entity\CommitteeUserProfile;
use App\Repository\CommitteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CommitteeProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly GlobalService           $globalService,
        private readonly UserRepository          $userRepository,
        private readonly CommitteeRepository     $committeeRepository,
        private readonly EntityManagerInterface  $entityManager,
        private UserService $userService,
        private TranslatorInterface $translator

    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();
        $content = $request->getContent();
        $contentData = json_decode($content, true);

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'edit-committee':
                return $this->editCommittee($request, $requestData);

            case 'delete-committee':
                return $this->deleteCommittee($request);

            case 'affect-operators':
                return $this->handleAffectOperatorsToCommitteeRequest($uriVariables, $contentData);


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
     * Traite l'enregistrement ou l'édition d'une nouvelle comité à partir des données fournies.
     */

    public function editCommittee($request, array $requestData): JsonResponse
    {
        try {
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Récupère l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupère ou crée le comité
            $id = $request->query->get('id') ? intval($request->query->get('id')) : null;
            $cohortId = $requestData['cohortId'] ? intval($requestData['cohortId']) : null;
            $cohort = $this->entityManager->getRepository(Cohort::class)->find($cohortId);
            if (!is_numeric($id)) {
                $id = null; // ou considère que c'est une création
            }
            if ($id) {
                $committee = $this->committeeRepository->find(intval($id));
                if (!$committee) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('global.committee_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
            } elseif (!empty($requestData['name'])) {
                $committee = new Committee();
            } else {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('committee.edit_committee.name_required'),
                ], Response::HTTP_BAD_REQUEST);
            }

            // Mise à jour des champs de base
            $committee->setCohort($cohort);
            $committee->setName($requestData['name']);
            if (isset($requestData['description'])) {
                $committee->setDescription($requestData['description']);
            }

            // Mise à jour des users en relation
            $userIds = isset($requestData['userIds']) ? $requestData['userIds'] : [];
            // Réinitialise les anciennes relation avec users

            // Récupère les anciens UserProfile liés au comité
            $existingCommitteeUserProfiles = $committee->getCommitteeUserProfiles();

            $currentUserIdsInCommittee = [];
            foreach ($existingCommitteeUserProfiles as $existingCommitteeUserProfile) {
                $userId = $existingCommitteeUserProfile->getUserProfile()->getUser()->getId();
                $currentUserIdsInCommittee[$userId] = $existingCommitteeUserProfile;
            }

            // Supprimer ceux qui ne sont plus dans la nouvelle liste
            foreach ($currentUserIdsInCommittee as $userId => $userProfileInCommittee) {
                if (!in_array($userId, $userIds)) {
                    $this->entityManager->remove($userProfileInCommittee);
                }
            }

            foreach ($userIds as $userId) {
                $user = $this->userRepository->find(intval($userId));
                $userProfile = $this->userService->findUserProfile($user, $cohort, UserRoleEnum::ROLE_OPERATOR);
                if (!$userProfile) {
                    $userProfile = new UserProfile();
                    $userProfile->setUser($user);
                    $userProfile->setCohort($cohort);
                    $userProfile->setRole(UserRoleEnum::ROLE_OPERATOR);
                    $this->userService->addRoleToUser($user, UserRoleEnum::ROLE_OPERATOR->value);
                    $this->entityManager->persist($userProfile);
                }
                $committeeUserProfile = $this->entityManager->getRepository(CommitteeUserProfile::class)->findOneBy(['committee' => $committee, 'userProfile' => $userProfile]);
                if (!$committeeUserProfile) {
                    $committeeUserProfile = new CommitteeUserProfile();
                    $committeeUserProfile->setCommittee($committee);
                    $committeeUserProfile->setUserProfile($userProfile);
                    $this->entityManager->persist($committeeUserProfile);
                }
            }


            // Vérifie que le nom n'est pas déjà utilisé par un comité non archivé (actif)
            $existingCommittee = $this->committeeRepository->findOneBy([
                'name' => $requestData['name'],
                'cohort' => $cohort,
                'isArchived' => false,
            ]);
    
            if ($existingCommittee && $existingCommittee->getId() !== $committee->getId()) {
                return new JsonResponse([
                    'message' => $this->translator->trans('committee.edit_committee.duplicate_committee_name')
                ], Response::HTTP_CONFLICT);
            }

            // Enregistrement
            $this->entityManager->persist($committee);
            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $id ? $this->translator->trans('committee.edit_committee.committee_updated') : $this->translator->trans('committee.edit_committee.committee_created'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


        
    /**
     * Cette fonction permet l'archivage comité
     * @param Request $request 
     * @return JsonResponse
     */
    public function deleteCommittee(Request $request): JsonResponse
    {
        try {
            // Récupération de l'ID du comité  à partir des paramètres de la requête
            $committeeId = $request->get('id');

            if ($committeeId === null) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' => $this->translator->trans('global.committee_id_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de l'entité Act à partir de son ID
            $committee = $this->committeeRepository->find($committeeId);

            if ($committee === null) {
                // Le comité n'existe pas dans la base de données
                return new JsonResponse(
                    ['message' => $this->translator->trans('global.non_existent_committee')],
                    Response::HTTP_NOT_FOUND
                );
            }

            // Archivage du comité
            /** @var Committee $committee */
            $committee->setIsArchived(true);
            $this->entityManager->flush();


            // Retour de la réponse de succès
            return new JsonResponse(
                ["message" => $this->translator->trans('committee.delete_committee')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => $this->translator->trans('committee.archive_committee_error') . $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /*
     * Traite l'affectation d'un intervenant ou plusieurs intervenants à un comité
     */
    public function handleAffectOperatorsToCommitteeRequest($uriVariables, $contentData): JsonResponse
    {
        try {
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Récupère l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' =>  $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Liste des clés autorisées
            $allowedKeys = [
                'userIds'
            ];

            // Vérification que toutes les clés dans $contentData sont autorisées
            $invalidKeys = array_diff(array_keys($contentData), $allowedKeys);

            if (!empty($invalidKeys)) {
                throw new \InvalidArgumentException($this->translator->trans('global.invalid_keys') . implode(', ', $invalidKeys));
            }

            $committeeId = $uriVariables['id'];
            $committee = $this->committeeRepository->find($committeeId);
            if (!$committee) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('committee.non_existent_committee_by_id') . $committeeId
                ], Response::HTTP_BAD_REQUEST);
            }
            $cohort = $committee->getCohort();

            // Mise à jour des users en relation
            $userIds = isset($contentData['userIds']) ? $contentData['userIds'] : [];

            // Récupère les anciens UserProfile liés au comité
            $existingCommitteeUserProfiles = $committee->getCommitteeUserProfiles();

            $currentUserIdsInCommittee = [];
            foreach ($existingCommitteeUserProfiles as $existingCommitteeUserProfile) {
                $userId = $existingCommitteeUserProfile->getUserProfile()->getUser()->getId();
                $currentUserIdsInCommittee[$userId] = $existingCommitteeUserProfile;
            }

            // Supprimer ceux qui ne sont plus dans la nouvelle liste
            foreach ($currentUserIdsInCommittee as $userId => $userProfileInCommittee) {
                if (!in_array($userId, $userIds)) {
                    $this->entityManager->remove($userProfileInCommittee);
                }
            }


            // Ajout les nouveux intervenant
            foreach ($userIds as $userId) {
                if (isset($currentUserIdsInCommittee[$userId])) {
                    continue; // déjà présent, on garde
                }
                $user = $this->userRepository->findOneBy(['id' => intval($userId)]);
                $userProfile = $this->userService->findUserProfile($user, $cohort, UserRoleEnum::ROLE_OPERATOR);
                if (!$userProfile) {
                    $userProfile = new UserProfile();
                    $userProfile->setUser($user);
                    $userProfile->setCohort($cohort);
                    $userProfile->setRole(UserRoleEnum::ROLE_OPERATOR);
                    $this->userService->addRoleToUser($user, UserRoleEnum::ROLE_OPERATOR->value);
                    $this->entityManager->persist($userProfile);
                }
                $committeeUserProfile = $this->entityManager->getRepository(CommitteeUserProfile::class)->findOneBy(['committee' => $committee, 'userProfile' => $userProfile]);
                if (!$committeeUserProfile) {
                    $committeeUserProfile = new CommitteeUserProfile();
                    $committeeUserProfile->setCommittee($committee);
                    $committeeUserProfile->setUserProfile($userProfile);
                    $this->entityManager->persist($committeeUserProfile);
                }
            }

            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $this->translator->trans('committee.affect_operators.members_assigned')
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
