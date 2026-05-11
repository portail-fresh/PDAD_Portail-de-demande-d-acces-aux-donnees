<?php

namespace App\State\Processor;


use App\Enum\UserRoleEnum;
use App\Entity\UserProfile;
use App\Service\UserService;
use App\Service\GlobalService;
use App\Repository\UserRepository;
use ApiPlatform\Metadata\Operation;
use App\Entity\CommitteeUserProfile;
use App\Repository\CohortRepository;
use App\Service\NotificationService;
use App\Entity\AffiliatedStructureUser;
use App\Repository\CommitteeRepository;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\UserProfileRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\AffiliatedStructureRepository;
use App\Service\ValidatorService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;


final class OperatorProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly Security                      $security,
        private readonly UserService                   $userService,
        private readonly GlobalService                 $globalService,
        private readonly RequestStack                  $requestStack,
        private readonly CommitteeRepository           $committeeRepository,
        private readonly UserRepository                $userRepository,
        private readonly UserProfileRepository         $userProfileRepository,
        private readonly CohortRepository              $cohortRepository,
        private readonly AffiliatedStructureRepository $affiliatedStructureRepository,
        private readonly EntityManagerInterface        $entityManager,
        private readonly ParameterBagInterface         $parameters,
        private readonly NotificationService           $notificationService,
        private readonly TranslatorInterface           $translator,
        private readonly ValidatorService              $validatorService,
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();
        $content = $request->getContent();
        $contentData = json_decode($content, true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'edit-operator':
                return $this->handleEditOperatorRequest($request, $contentData);

            case 'archive-operator':
                return $this->deleteOperator($request);

            case 'affect-to-committee':
                return $this->handleAffectOperatorToCommitteeRequest($request, $contentData);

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

    /*
     *  Traite la création ou la modification d’un intervenant d’une cohorte.
     */
    public function handleEditOperatorRequest(Request $request, array $contentData): JsonResponse
    {
        try {
            // Vérification du token
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            // Vérifier que toutes les données requises sont présentes
            foreach (['email', 'firstname', 'lastname', 'cohortId'] as $field) {
                if (empty($contentData[$field])) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.required_data_missing'). $field
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            // Récupération de la cohorte
            $cohort = $this->cohortRepository->find($contentData['cohortId']);
            if (!$cohort) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.cohort_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

            $isEdit = $request->query->has('id');
            $committeeIds = isset($contentData['committeeIds']) ? $contentData['committeeIds'] : [];
            $affiliatedStructureIds = isset($contentData['affiliatedStructureIds']) ? $contentData['affiliatedStructureIds'] : [];

            if ($isEdit) {
            // Édition : récupérer l'utilisateur existant
            $user = $this->userRepository->find((int) $request->query->get('id'));
            } else {
                // Création : créer le nouvel utilisateur
                $result = $this->userService->createUserWithRole($contentData + ['role' => UserRoleEnum::ROLE_OPERATOR]);
                $user = $result['user'];
            }

            if (!$user) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.user_not_found')
                ], Response::HTTP_NOT_FOUND);
            }
            // Gestion du UserProfile
            // Attribution profil chercheur par défaut
            $this->userService->assignResearcherRoleToUser($user, $cohort);
            $userProfile = $this->userService->findUserProfile($user, $cohort, UserRoleEnum::ROLE_OPERATOR);
            if ($userProfile) {
                $userProfile->setIsArchived(false); // désarchiver si existant
            } else {
                // si existe pas un user profile de cet utilisateur et cette cohorte: : on crée
                $userProfile = new UserProfile();
                $userProfile->setUser($user);
                $userProfile->setRole(UserRoleEnum::ROLE_OPERATOR);
                $userProfile->setCohort($cohort);
            }
            $this->userService->addRoleToUser($user, UserRoleEnum::ROLE_OPERATOR->value);
            $this->entityManager->persist($userProfile);

            // Mise à jour des structures rattachées
            // Vider les structures existants de l'utilisateur
            foreach ($user->getAffiliatedStructureUsers() as $affiliatedStructure) {
                $this->entityManager->remove($affiliatedStructure);
            }

            // Ajouter les nouvelles structures de rattachements
            foreach ($affiliatedStructureIds as $affiliatedStructureId) {
                $affiliatedStructureId = intval($affiliatedStructureId);
                $affiliatedStructure = $this->affiliatedStructureRepository->findOneBy(['id' => $affiliatedStructureId]);
                if (!$affiliatedStructure) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('affiliated_structure.affiliated_structure_not_found'). $affiliatedStructureId
                    ], Response::HTTP_BAD_REQUEST);
                }
                $affiliatedStructureUser = new AffiliatedStructureUser();
                $affiliatedStructureUser->setUser($user);
                $affiliatedStructureUser->setAffiliatedStructure($affiliatedStructure);
                $this->entityManager->persist($affiliatedStructureUser);
            }

            // Mise à jour user
            if ($isEdit) {
                $existingUser = $this->userRepository->findOneBy(['email' =>$contentData['email']]);
                if ($existingUser && $existingUser->getId() !== $user->getId()) {
                    return new JsonResponse(['status' => 'error', 'message' => $this->translator->trans('global.email_exists')], Response::HTTP_CONFLICT);
                }
                // Vérification de la non contenance des caractères spéciaux pour nom et prénom à l'exception du (-)
                $firstName = $contentData['firstname'];
                $lastName = $contentData['lastname'];
                $this->validatorService->validateField($firstName, $this->translator->trans('fields.firstName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
                $this->validatorService->validateField($lastName, $this->translator->trans('fields.lastName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
                $user->setFirstname($contentData['firstname']);
                $user->setLastname($contentData['lastname']);
                $user->setEmail($contentData['email']);
                // Vider les comités existants de user profile
                foreach ($userProfile->getCommitteeUserProfiles() as $userProfileCommittee) {
                    $this->entityManager->remove($userProfileCommittee);
                }
            }
            // Ajouter les nouveaux comités
            foreach ($committeeIds as $committeeId) {
                $committeeId = intval($committeeId);
                $committee = $this->committeeRepository->find($committeeId);
                if (!$committee) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('committee.non_existent_committee_by_id') . $committeeId
                    ], Response::HTTP_BAD_REQUEST);
                }
                $committeeUserProfile = new CommitteeUserProfile();
                $committeeUserProfile->setUserProfile($userProfile);
                $committeeUserProfile->setCommittee($committee);
                $this->entityManager->persist($committeeUserProfile);
            }

            $this->entityManager->flush();

            if (!$isEdit) {
                //envoie d'email
                $activationLink = sprintf(
                    '%s?token=%s',
                    $this->parameters->get('app.user_verification_url'),
                    $user->getResetToken()
                );
                $condition = $user->isActive();
            $subConditions = [];
            $existingArchivedProfile = $this->userProfileRepository->findOneBy([
                    'user'       => $user,
                    'cohort'     => $cohort,
                    'isArchived' => true,
            ]);
            if($existingArchivedProfile)
                {
                    $subConditions =  ['isNew' => $result['isNew']];
                    if (isset($subConditions['isNew']) && $subConditions['isNew'] === false) {
                        $activationLink .= '&reset=true';
                    }
                }

                $adminEmails = [];
                $admins = $this->userProfileRepository->getCohortAdministrators($cohort->getId());
                $adminEmails = array_unique(array_map(
                    fn($adminProfile) => $adminProfile->getUser()->getEmail(),
                    $admins
                ));
                $cohortList[] = [
                    'name' => $cohort->getName(),
                    'adminEmails' => $adminEmails,
                ];

                $profile = UserRoleEnum::ROLE_OPERATOR;

                $dataMessage = [
                    '$firstname' => $user->getFirstName(),
                    '$lastname' => $user->getLastname(),
                    '$enProfile' => $profile->getLabels()['en'],
                    '$frProfile' => $profile->getLabels()['fr'],
                    '$link' => $activationLink,
                ];
                $this->notificationService->sendNotificationEmail($user->getEmail(), 1, $dataMessage, $cohortList, $condition,$subConditions);
            }

            return new JsonResponse([
                'message' => $this->translator->trans('operator.edit_operator.operator_saved')
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
           return new JsonResponse([
                'message' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /*
     * Traite l'affectation d'un intervenant à un ou plusieurs comités
     */
    public function handleAffectOperatorToCommitteeRequest(Request $request, array $contentData): JsonResponse
    {
        try {

            // Vérification du token
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' =>  $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }
            // Liste des clés autorisées
            $allowedKeys = [
                'committeeIds'
            ];

            // Vérification que toutes les clés dans $contentData sont autorisées
            $invalidKeys = array_diff(array_keys($contentData), $allowedKeys);

            if (!empty($invalidKeys)) {
                throw new \InvalidArgumentException($this->translator->trans('global.invalid_keys') . implode(', ', $invalidKeys));
            }

            // Récupération de l'ID profile de l'intervenant à partir des paramètres de la requête
            $userProfileId = $request->get('id');


            if (!$userProfileId) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('global.required_id_profile')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Recuperation le profile
            $userProfile = $this->userProfileRepository->find($userProfileId);

            // Vider les comités existants de l'utilisateur
            foreach ($userProfile->getCommitteeUserProfiles() as $userProfileCommitee) {
                $this->entityManager->remove($userProfileCommitee);
            }

            // Ajouter les nouveaux comités
            foreach ($contentData['committeeIds'] as $committeeId) {
                $committeeId = intval($committeeId);
                $committee = $this->committeeRepository->find($committeeId);
                if (!$committee) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('committee.non_existent_committee_by_id') . $committeeId
                    ], Response::HTTP_BAD_REQUEST);
                }
                $commiteeUserProfile = new CommitteeUserProfile();
                $commiteeUserProfile->setUserProfile($userProfile);
                $commiteeUserProfile->setCommittee($committee);
                $this->entityManager->persist($commiteeUserProfile);
            }

            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $this->translator->trans('operator.affect_to_committee.operator_assigned_to_committee')
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Archivage Intervenant
     */
    public function deleteOperator(Request $request): JsonResponse
    {
        try {
            // Récupération de l'ID profile de l'intervenant à partir des paramètres de la requête
            $userProfileId = $request->get('id');

            if ($userProfileId === null) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' => $this->translator->trans('global.required_id_profile')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de l'utilisateur à partir de son ID
            $userProfile = $this->userProfileRepository->find($userProfileId);

            if (!$userProfile) {
                // L'utilisateur n'existe pas dans la base de données
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('global.user_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }

            // Archivage de l'intervenant
            $userProfile->setIsArchived(true);

            foreach ($userProfile->getCommitteeUserProfiles() as $cup) {
             $this->entityManager->remove($cup);
            }
            
            $this->entityManager->flush();
            $this->userService->syncUserRoleWithProfiles($userProfile->getUser(), 'ROLE_OPERATOR');
            $this->entityManager->flush();

            // Retour de la réponse de succès
            return new JsonResponse(
                ["message" => $this->translator->trans('operator.archive_operator')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => $this->translator->trans('operator.archive_operator_error') . $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
