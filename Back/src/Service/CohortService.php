<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Cohort;
use App\Enum\UserRoleEnum;
use App\Entity\UserProfile;
use App\Repository\UserRepository;
use App\Repository\CohortRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserProfileRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class CohortService
{
    public function __construct(

        private CohortRepository $cohortRepository,
        private EntityManagerInterface $entityManager,
        private NotificationService $notificationService,
        private UserRepository $userRepository,
        private UserService $userService,
        private readonly UserProfileRepository $userProfileRepository,
        private readonly ParameterBagInterface  $parameters,
        private string $userVerificationUrl,
        private readonly TranslatorInterface $translator
    ) {}

    /**
     * Assigne une liste de cohortes à un administrateur donné.
     * Archive les anciennes affectations qui ne sont plus valides.
     */
    public function assignCohortsToAdmin(User $userAdmin, array $cohortIds, bool $new = false): void
    {
        // Récupérer les profils existants de l'utilisateur
        $existingAdminProfiles = $this->userService->getUserProfilesByRole($userAdmin, UserRoleEnum::ROLE_ADMIN);
        // Préparer une map [cohortId => UserProfile] pour accès rapide
        $profileMap = [];
        foreach ($existingAdminProfiles as $profile) {
            if ($profile->getCohort() !== null) {
                $profileMap[$profile->getCohort()->getId()][] = $profile;
            }
        }
        
        // Récupérer les cohortes demandées
        if (!empty($cohortIds)) {
            $newCohorts = $this->cohortRepository->findBy(['id' => $cohortIds]);
        } else {
            $newCohorts = []; // Aucun résultat, éviter la requête SQL vide
        }

        // Marquer comme archivés les profils dont la cohorte n'est plus dans la liste
        $usersToCheck = [];
        foreach ($profileMap as $cohortId => $profiles) {
            if (!in_array($cohortId, $cohortIds, true)) {
                foreach ($profiles as $profile) {
                    if (!$profile->isArchived()) {
                        $profile->setIsArchived(true);
                        $usersToCheck[$profile->getUser()->getId()] = $profile->getUser();
                    }
                }
            }
        }

        // Enregistrer pr pouvoir mettre à jour les rôles sur l'entité User
        $this->entityManager->flush();

        // Retirer le rôle ADMIN si plus aucun profil actif
        foreach ($usersToCheck as $user) {
            $this->userService->syncUserRoleWithProfiles(
                $user,
                UserRoleEnum::ROLE_ADMIN->value
            );
        }
        // Ajouter les cohortes manquantes
        $cohortList = [];
        foreach ($newCohorts as $cohort) {
            $cohortId = $cohort->getId();
            $isNew = false;
            if (!isset($profileMap[$cohortId])) {
                $userProfile = new UserProfile();
                $userProfile->setUser($userAdmin);
                $userProfile->setCohort($cohort);
                $userProfile->setRole(UserRoleEnum::ROLE_ADMIN);
                $userProfile->setIsArchived(false);
                $this->entityManager->persist($userProfile);
                $isNew = true;
                $adminEmails = [];
                
                $cohortList[] = [
                    'name' => $cohort->getName(),
                    'adminEmails' => $adminEmails,
                ];
            } else {
                 // Profils existants, réactiver ceux archivés
                foreach ($profileMap[$cohortId] as $profile) {
                    if ($profile->isArchived()) {
                        $profile->setIsArchived(false);
                        $adminEmails = [];

                        // Ajouter à la liste globale
                        $cohortList[] = [
                            'name' => $cohort->getName(),
                            'adminEmails' => $adminEmails,
                        ];
                    }
                }
            }
            // Attribution profil chercheur par défaut
            $this->userService->assignResearcherRoleToUser($userAdmin, $cohort);
        }
        $this->entityManager->flush();
        $adminProfile = UserRoleEnum::ROLE_ADMIN;
        if (!empty($cohortList)) {
            if ($new) {
                $condition = $userAdmin->isActive();
                $subConditions = [];
                 $activationLink = sprintf(
                    '%s?token=%s',
                    $this->userVerificationUrl,
                    $userAdmin->getResetToken()
                );
            $existingArchivedProfile = $this->userProfileRepository->findOneBy([
                    'user'       => $userAdmin,
                    'cohort'     => $cohort,
                    'isArchived' => true,
            ]);
            if($existingArchivedProfile)
                {
                    $subConditions =  ['isNew' => $isNew];
                    if (isset($subConditions['isNew']) && $subConditions['isNew'] === false) {
                        $activationLink .= '&reset=true';
                    }
                }
                $dataMessage = [
                    '$firstname' => $userAdmin->getFirstName(),
                    '$lastname' => $userAdmin->getLastname(),
                    '$enProfile' => $adminProfile->getLabels()['en'],
                    '$frProfile' => $adminProfile->getLabels()['fr'],
                    '$link' => $activationLink,
                ];
                // Vérifier si le compte est actif
                $this->notificationService->sendNotificationEmail(
                    $userAdmin->getEmail(),
                    1,
                    $dataMessage,
                    $cohortList,
                    $condition,
                    $subConditions
                );
            } else {
                // Préparer les données de notification
                // Vérifier si le compte est actif
                $condition = $userAdmin->isActive();
                $subConditions = [];
                $activationLink = sprintf(
                    '%s?token=%s',
                    $this->parameters->get('app.user_verification_url'),
                    $userAdmin->getResetToken()

                );
            $existingArchivedProfile = $this->userProfileRepository->findOneBy([
                    'user'       => $userAdmin,
                    'cohort'     => $cohort,
                    'isArchived' => true,
            ]);
            if($existingArchivedProfile)
                {
                    $subConditions = ['isNew' => $isNew];
                    if (isset($subConditions['isNew']) && $subConditions['isNew'] === false) {
                     $activationLink .= '&reset=true';
                     }
                }
               
                $dataMessage = [
                    '$firstname' => $userAdmin->getFirstname(),
                    '$lastname' => $userAdmin->getLastname(),
                    '$enProfile' => $adminProfile->getLabels()['en'],
                    '$frProfile' => $adminProfile->getLabels()['fr'],
                    '$link' => $activationLink,
                ];


                // Envoyer une notification à l’admin
                $this->notificationService->sendNotificationEmail(
                    $userAdmin->getEmail(),
                    4,
                    $dataMessage,
                    $cohortList,
                    $condition,
                    $subConditions
                );
            }
        }
    }

    /**
     * Assigne une liste des administrateurs à un cohorte donné.
     * Archive les anciennes affectations qui ne sont plus valides.
     * Peut être utilisée depuis plusieurs APIs.
     */
    public function assignAdminsToCohort(Cohort $cohort, array $requestData): void
    {
        // Vérification des champs relatifs au nouveau administrateur s ils sont remplis 
        $this->validateNewAdminFields($requestData);

        $usersToSyncRoles = [];
        $protectedUserIds = [];
        // Indexer les UserProfiles admin existants (userId => UserProfile)
        $existingAdminProfiles = [];
        foreach ($cohort->getUserProfiles() as $profile) {
            if ($profile->getRole() === UserRoleEnum::ROLE_ADMIN) {
                $existingAdminProfiles[$profile->getUser()->getId()] = $profile;
            }
        }

        // Marquer les IDs présents (pour éviter de les archiver après)
        $processedIds = [];
        $submittedUserIds = $requestData['userIds'];
        // Traiter les utilisateurs soumis
        foreach ($submittedUserIds as $userId) {
            $user = $this->userRepository->find($userId);
            $processedIds[] = intval($userId);
            $isNew = false;
            $wasArchived = false;

            if (isset($existingAdminProfiles[$userId])) {
                $existingAdminProfile = $existingAdminProfiles[$userId];

                // Vérifier s’il était archivé AVANT
                if ($existingAdminProfile->isArchived()) {
                    $wasArchived = true;
                } else {
                    $protectedUserIds[] = intval($userId);
                }               
                // Désarchiver si nécessaire
                $existingAdminProfiles[$userId]->setIsArchived(false);
                $usersToSyncRoles[$userId] = $user;
                
            } else {
                // Nouveau profil admin
                $isNew = true;
                $userProfile = $this->createAdminProfile($user, $cohort);
            }
            $this->userService->addRoleToUser($user, UserRoleEnum::ROLE_ADMIN->value);

            if ($isNew || $wasArchived) {
                $this->notifyAdmin($user, $cohort, $isNew);
            }
            // Synchronyser le rôle ADMIN 
            $usersToSyncRoles[$user->getId()] = $user;
        }

        // Création d’un nouvel administrateur
        if (!empty($requestData['firstname']) && !empty($requestData['lastname']) && !empty($requestData['email'] )) {

            $user = null;
            $userId = null;
            $userProfile = null;

            // Ajout nouvel utilisateur
            $requestData['role'] = UserRoleEnum::ROLE_ADMIN;
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' =>$requestData['email']]);
            if($user){
                $userId = $user->getId();
                $userProfile = $this->entityManager->getRepository(UserProfile::class)->findOneBy([
                'user' => $user,
                'cohort' => $cohort,
                'role' => $requestData['role']
                ]);
                if ($userProfile && array_key_exists($userId, $existingAdminProfiles)) {
                    // L'utilisateur a un profil admin et il existe toujours dans la liste des admins à assigner
                    // ne pas l’archiver
                    $protectedUserIds[] = $userId;
                }                 
                
                $usersToSyncRoles[] = $user;
            }
           if (!$userProfile || ($userProfile !== null && $user && !in_array($userId, $submittedUserIds) && $userProfile->isArchived()) ) {
                $result = $this->userService->createUserWithRole($requestData);
                // Attribution profil chercheur par défaut
                $this->userService->assignResearcherRoleToUser($result['user'], $cohort);

                $newAdminUser = $result['user'];
                $usersToSyncRoles[] = $newAdminUser;
                // Ajouter le profil Admin de l'utilisateur
                if(!$userProfile) {
                    $userProfile = $this->createAdminProfile($newAdminUser, $cohort);
                } else {
                    $userProfile->setIsArchived(false);
                    $usersToSyncRoles[] = $userProfile->getUser();
                }

                $this->notifyNewAdmin($newAdminUser, $cohort, $result['isNew']);
                
            }
        } 

        // Archiver les anciens profils non soumis et synchroniser les rôles
        foreach ($existingAdminProfiles as $userId => $profile) {
            if (!in_array($userId, $processedIds, true) && !in_array($userId, $protectedUserIds, true)) {     
                if (!$profile->isArchived()) {
                    $profile->setIsArchived(true);
                    $usersToSyncRoles[$userId] = $profile->getUser(); 
                }
            }
        }
        // Sauvegarde pour synchroniser ensuite les rôles
        $this->entityManager->flush();

        // Synchroniser le rôle ADMIN pour chaque utilisateur concerné
        foreach ($usersToSyncRoles as $user) {
            $this->userService->syncUserRoleWithProfiles(
                $user,
                UserRoleEnum::ROLE_ADMIN->value
            );
        }

        $this->entityManager->flush();
    }

    /**
     * Création nouveau profil administrateur attaché à une cohorte
     */
    private function createAdminProfile(User $user, Cohort $cohort): UserProfile
    {
        $userProfile = new UserProfile();
        $userProfile->setUser($user);
        $userProfile->setRole(UserRoleEnum::ROLE_ADMIN);
        $userProfile->setCohort($cohort);
        $userProfile->setIsArchived(false);
        $cohort->addUserProfile($userProfile);
        $this->entityManager->persist($userProfile);
        return $userProfile;
    }

    /**
     * Notifier administrateur de son assignement à une cohorte, nouveau utilisateur ajouté
     */
    private function notifyNewAdmin(User $newAdminUser, Cohort $cohort, bool $isNew): void
    {
        $activationLink = sprintf(
            '%s?token=%s',
            $this->userVerificationUrl,
            $newAdminUser->getResetToken()
        );

        // Vérifier si le compte est actif
        $condition = $newAdminUser->isActive();
        $subConditions = [];
        $existingArchivedProfile = $this->userProfileRepository->findOneBy([
                'user'       => $newAdminUser,
                'cohort'     => $cohort,
                'isArchived' => true,
        ]);
                $cohortList = [];
                $adminEmails = [];
                $cohortList[] = [
                    'name' => $cohort->getName(),
                    'adminEmails' => $adminEmails,
                ];
        if($existingArchivedProfile)
            {
                $subConditions =  ['isNew' => $isNew];
                if (isset($subConditions['isNew']) && $subConditions['isNew'] === false) {
                    $activationLink .= '&reset=true';
                }
            }
        $dataMessage = [
            '$firstname' => $newAdminUser->getFirstName(),
            '$lastname' => $newAdminUser->getLastname(),
            '$enProfile' => UserRoleEnum::ROLE_ADMIN->getLabels()['en'],
            '$frProfile' => UserRoleEnum::ROLE_ADMIN->getLabels()['fr'],
            '$link' => $activationLink,
        ];
        $this->notificationService->sendNotificationEmail($newAdminUser->getEmail(), 1, $dataMessage, $cohortList, $condition, $subConditions);

    }
    
    /**
     * Notifier administrateur de son assignement à une cohorte, utilisateur déja existant
     */
    private function notifyAdmin(User $user, Cohort $cohort, bool $isNew): void
    {
        // Notification pour les admins
        // Préparer les données de notification
        // Vérifier si le compte est actif
        $adminProfile = UserRoleEnum::ROLE_ADMIN;

        $condition = $user->isActive();
        $activationLink = sprintf(
            '%s?token=%s',
            $this->parameters->get('app.user_verification_url'),
            $user->getResetToken()
        );
        // Vérifier si le compte est actif
        $condition = $user->isActive();
        $subConditions = [];
        $existingArchivedProfile = $this->userProfileRepository->findOneBy([
                'user'       => $user,
                'cohort'     => $cohort,
                'isArchived' => true,
        ]);
        if($existingArchivedProfile)
            {
                $subConditions = ['isNew' => $isNew];
                if (isset($subConditions['isNew']) && $subConditions['isNew'] === false) {
                    $activationLink .= '&reset=true';
                }
            }

                $dataMessage = [
                '$firstname' => $user->getFirstName(),
                '$lastname' => $user->getLastname(),
                '$enProfile' => $adminProfile->getLabels()['en'],
                '$frProfile' => $adminProfile->getLabels()['fr'],
                '$link' => $activationLink,
            ];

            $cohortList = [];
            $adminEmails = [];
            $cohortList[] = [
                'name' => $cohort->getName(),
                'adminEmails' => $adminEmails,
            ];

            $this->notificationService->sendNotificationEmail(
                $user->getEmail(),
                4,
                $dataMessage,
                $cohortList,
                $condition,
                $subConditions
            );    
    }

    /**
     * Validation des champs relatifs à la création d’un nouvel administrateur : si l’un des champs est renseigné, tous les champs doivent l’être
     */
    private function validateNewAdminFields(array $requestData): void
    {
        $hasAnyField =
            !empty($requestData['firstname']) ||
            !empty($requestData['lastname']) ||
            !empty($requestData['email']);

        if (!$hasAnyField) {
            return;
        }

        $errors = [];

        if (empty($requestData['firstname'])) {
            $errors[] = $this->translator->trans('cohort.assign_admin.firstname_required');
        }

        if (empty($requestData['lastname'])) {
            $errors[] = $this->translator->trans('cohort.assign_admin.lastname_required');
        }

        if (empty($requestData['email'])) {
            $errors[] = $this->translator->trans('cohort.assign_admin.email_required');
        }

        if ($errors) {
            throw new BadRequestHttpException(implode(' ', $errors));
        }
    }
}
