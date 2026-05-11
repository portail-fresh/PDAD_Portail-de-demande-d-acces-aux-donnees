<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Cohort;
use App\Entity\Database;
use App\Enum\UserRoleEnum;
use App\Entity\Application;
use App\Entity\UserProfile;
use App\Repository\UserRepository;
use App\Service\ApplicationService;
use App\Service\NotificationService;
use App\Repository\CohortRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserProfileRepository;
use App\DBAL\Types\ApplicationStatusesType;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


class UserService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly CohortRepository $cohortRepository,
        private readonly UserPasswordHasherInterface $passwordEncoder,
        private readonly UserProfileRepository $userProfileRepository,
        private readonly TranslatorInterface     $translator,
        private readonly NotificationService       $notificationService,
        private readonly ApplicationService       $applicationService,
        private readonly ValidatorService       $validatorService,
        private readonly string $userVerificationUrl,
    ) {}



    public function createUserWithRole(array $requestData, bool $sendActivationEmail = false): array
    {
        if (empty($requestData['firstname']) || empty($requestData['lastname']) || empty($requestData['email'])) {
            throw new \InvalidArgumentException("Données utilisateur requises manquantes.");
        }

        // Vérifier le format de l'email
        if (!filter_var($requestData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Format d'email invalide.");
        }

        // Chaque utilisateur par defaut est un chercheur
        $roles = [UserRoleEnum::ROLE_RESEARCHER->value];
        $role = UserRoleEnum::ROLE_RESEARCHER; //default role

        // Vérification contre une liste autorisée (sécurité !)
        if (isset($requestData['role'])) {
            $role = $requestData['role'];
            $allowedRoles = [UserRoleEnum::ROLE_ADMIN, UserRoleEnum::ROLE_OPERATOR, UserRoleEnum::ROLE_RESEARCHER];
            if (!in_array($role, $allowedRoles, true)) {
                throw new \InvalidArgumentException("$role est un role invalide");
            }
            $roles[] = $role->value;
        }

        // Recherche d'un utilisateur existant par email
        $existingUser = $this->userRepository->findOneBy(['email' => $requestData['email']]);
        // Interdire l’ajout du super administrateur en tant qu’administrateur
        if ($existingUser && in_array('ROLE_SUPERADMIN', $existingUser->getRoles(), true)) {
            throw new AccessDeniedHttpException($this->translator->trans('global.email_superadmin_error'));
        }
        if ($existingUser) {
            // Vérification de l'appartenance à une cohorte en tant qu'intervenant
            if (!empty($requestData['cohortId'])) {

                $cohort = $this->cohortRepository->find($requestData['cohortId']);
                if (!$cohort) {
                    throw new \RuntimeException($this->translator->trans('global.cohort_not_found'));
                }
                $existingOperatorProfile = $this->userProfileRepository->findOneBy([
                    'user'       => $existingUser,
                    'cohort'     => $cohort,
                    'role'       => 'ROLE_OPERATOR',
                    'isArchived' => false,
                ]);
                

                if ($existingOperatorProfile !== null) {
                    throw new \RuntimeException($this->translator->trans('global.operator_cohort_already_exists'));
                }
            }
            if ($role != UserRoleEnum::ROLE_RESEARCHER) {
                return [
                    'user' => $existingUser,
                    'isNew' => false
                ];
            }
            // Cas où compte utilisateur déjà existant
            if ($sendActivationEmail) {
                if (!$existingUser->getResetToken()) {
                    $token = bin2hex(random_bytes(32));
                    $existingUser->setResetToken($token);


                    $expiresAt = new \DateTime('+48 hour');
                    $immutableDateTime = \DateTimeImmutable::createFromMutable($expiresAt);
                    $existingUser->setTokenResetPasswordExpireAt($immutableDateTime);
                    $this->entityManager->flush();
                }

                $activationLink = sprintf(
                '%s?token=%s&reset=true',
                    $this->userVerificationUrl,
                $existingUser->getResetToken()

                );
                $dataMessage = [
                    '$firstname' => $existingUser->getFirstname(),
                    '$lastname' => $existingUser->getLastname(),
                    '$link' => $activationLink,
                ];
                $this->notificationService->sendNotificationEmail($existingUser->getEmail(),28, $dataMessage, null);
            
                return [
                    'user' => $existingUser,
                    'isNew' => false
                ];
            }
        }

        // Création un nouvel utilisateur
        $user = new User();
        // Vérification de la non contenance des caractères spéciaux pour nom et prénom à l'exception du (-)
        $firstName = $requestData['firstname'];
        $lastName = $requestData['lastname'];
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
        $user->setFirstname($requestData['firstname']);
        $user->setLastname($requestData['lastname']);
        $user->setEmail($requestData['email']);
        $fieldsToSetters = [
            'position' => 'setPosition',
            'phoneNumber' => 'setPhoneNumber',
            'institution' => 'setInstitution',
            'laboratory' => 'setLaboratory',
            'orcidNumber' => 'setOrcidNumber',
            'address' => 'setAddress',
        ];

        foreach ($fieldsToSetters as $field => $setter) {
            if (!empty($requestData[$field])) {
                $user->$setter($requestData[$field]);
            }
        }

        // Générer un mot de passe temporaire sécurisé
        $password = isset($requestData['password']) && $requestData['password'] ? $requestData['password'] : bin2hex(random_bytes(30));
        $encodedPassword = $this->passwordEncoder->hashPassword($user, $password);
        $user->setPassword($encodedPassword);
        $user->setIsActive(false);
        $user->setIsArchived(false);
        // Générer un token unique pour la réinitialisation du mot de passe
        $token = bin2hex(random_bytes(32));

        // Enregistrer le token et sa date d'expiration dans l'utilisateur
        $user->setResetToken($token);

        // Définir une date d'expiration pour le token (48 heures)
        $expiresAt = new \DateTime('+48 hour');
        $immutableDateTime = \DateTimeImmutable::createFromMutable($expiresAt);
        $user->setTokenResetPasswordExpireAt($immutableDateTime);
        $user->setRoles($roles);

        $this->entityManager->persist($user);

        return [
            'user' => $user,
            'isNew' => true
        ];
    }
    // Ajout profile chercheur à l'utilisateur
    public function assignResearcherRoleToUser(User $user, Cohort $cohort): void
    {
        try {
            // Vérifier si l'utilisateur a déjà le profil chercheur
            $existingResearcherProfile = $this->userProfileRepository->findOneBy([
                'user' => $user,
                'cohort' => $cohort,
                'role' => UserRoleEnum::ROLE_RESEARCHER,
            ]);

            // Si le profil n'existe pas, le créer, l'ajouter à la cohorte
            if (!$existingResearcherProfile) {
                $userProfile = new UserProfile();
                $userProfile->setUser($user);
                $userProfile->setRole(UserRoleEnum::ROLE_RESEARCHER);
                $cohort->addUserProfile($userProfile);
                $this->entityManager->persist($userProfile);

            } else {
                $existingResearcherProfile->setIsArchived(false);
            }

        } catch (\Throwable $e) {
            $message = $this->translator->trans('global.role_assignment_researcher_error', ['%id%' => $user->getId()]);
            throw new \LogicException(
                $message,
                0, 
                $e  
            );
        }
    }

    // Synchronise un rôle utilisateur en fonction de l’existence de profils actifs.
    public function syncUserRoleWithProfiles(User $user, string $role, ?bool $isAdminArchive = null): void
    {
        try {
            // Profils actifs pour ce rôle
            $activeProfiles = $this->userProfileRepository->findOneBy([
                'user'       => $user,
                'role'       => $role,
                'isArchived' => false,
            ]);

            $roles = $user->getRoles();
            $hasRole = in_array($role, $roles, true);
            // cette condition permet de préserver le rôle Admin et de ne le retirer qu'au cas d'archivage
            $canSyncRole =
                $role !== UserRoleEnum::ROLE_ADMIN->value
                || $isAdminArchive === true;

            // Aucun profil actif, on retire le rôle
            if (empty($activeProfiles) && $hasRole && $canSyncRole) {
                $roles = array_filter($roles, fn ($r) => $r !== $role);
                $user->setRoles(array_values($roles));
            }

            //  Profil actif présent, on ajoute le rôle si non existant
            if (!empty($activeProfiles) && !$hasRole) {
                $roles[] = $role;
                $user->setRoles(array_unique($roles));
            }
            

        } catch (\Throwable $e) {
            $message = $this->translator->trans('global.role_sync_error', ['%id%' => $user->getId()]);
            throw new \LogicException(
                $message,
                0,        
                $e        
            );
        }

    }


    public function searchUserProfile(User $currentUser, ?Database $database, string $role): UserProfile
    {
        // Récupération de la cohorte
        $firstCohort = null;
        if ($database !== null) {
            $cohortDatabase = $database->getCohortDatabases()->first();
            $firstCohort = $cohortDatabase ? $cohortDatabase->getCohort() : null;
        }

        // Recherche ou création du UserProfile
        $userProfile = $this->entityManager->getRepository(UserProfile::class)->findOneBy([
            'user' => $currentUser,
            'cohort' => $firstCohort,
            'role' => $role
        ]);

        if ($userProfile === null) {
            $userProfile = (new UserProfile())
                ->setUser($currentUser)
                ->setRole(UserRoleEnum::ROLE_RESEARCHER)
                ->setCohort($firstCohort);

            $this->entityManager->persist($userProfile);
        }

        return $userProfile;
    }

    /* Ajout un role à l'utilisateur */
    public function addRoleToUser(User $user, string $role): void
    {
        $existingRoles = $user->getRoles();
        if (!in_array($role, $existingRoles, true)) {
            $existingRoles[] = $role;
            $user->setRoles($existingRoles);
        }
    }

    // Récuperer l'objet userProfile de l'utilisateur
    public function findUserProfile(User $user, Cohort $cohort, UserRoleEnum $role, ?bool $isArchived = null): ?UserProfile
    {
        $criteria = [
            'user'   => $user,
            'cohort'=> $cohort,
            'role'  => $role,
        ];

        if ($isArchived !== null) {
            $criteria['isArchived'] = $isArchived;
        }

        $userProfile = $this->entityManager->getRepository(UserProfile::class)->findOneBy($criteria);
        return $userProfile;
    }


    /**
     * Détermine le profil ayant le rôle le plus prioritaire parmi une liste.
     */
    public function getHighestPriorityRole(array $profiles): ?array
    {
        // Ordre de priorité du plus fort au plus faible
        $priorities = [
            'ROLE_SUPERADMIN' => 4,
            'ROLE_ADMIN'      => 3,
            'ROLE_OPERATOR'   => 2,
            'ROLE_RESEARCHER' => 1,
        ];

        $highestProfile = null;
        $highestPriority = 0;

        foreach ($profiles as $profile) {
            $role = $profile['role'] ?? null;
            if ($role && isset($priorities[$role]) && $priorities[$role] > $highestPriority) {
                $highestPriority = $priorities[$role];
                $highestProfile = [
                    'id'   => $profile['id'] ?? null,
                    'role' => $role,
                ];
            }
        }

        return $highestProfile;
    }


    /**
     * Regroupement des profils pour les notifier
     */
    public function collectReceiverProfiles(Application $application, ?UserProfile $researcherProfile): array
    {
        $receivers = [];
        if ($researcherProfile) {
            $receivers[] = $researcherProfile;
        }
        // Cohorte liée
        $cohort = $application->getCohortDatabase()?->getCohortDatabases()?->first()?->getCohort();

        if (!$cohort) {
            throw new \LogicException($this->translator->trans('global.cohort_not_found'));
        }
        $admins = $this->userProfileRepository->getCohortAdministrators($cohort->getId());
        $operators = $this->userProfileRepository->getOperatorsForApplication($application->getId());

        $receivers = array_merge($receivers, $admins, $operators);

        return $receivers;
    }


    /*
    Send email to chercheur
    */
    public function sendNotificationEmailToResearcher(Application $application, int $idNotif, array $params= []){
            
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            $cohortName = $cohort->getName();
            $subConditions = [];
            $note = $params['note'] ?? '';
            $texte = $params['texte'] ?? '';

            $researcher = $application->getResearcher()->getUser();
            if (isset($params['isFavorable'])) {
                $condition = $params['isFavorable'] == 'true' ? true : false;
                $subject = $params['isFavorable'] == 'true' ? "Demande validée" : "Demande refusée";
                $enSubject = $params['isFavorable'] == 'true' ? "Request Validated" : "Request Refused";
            } elseif (isset($params['newStatus'])) {
                $condition = $params['newStatus'];
            } elseif (isset($params['isEligible'])) {
                $condition = $params['isEligible'] == 'true' ? true : false;
                $subject = $params['isEligible'] == 'true' ? "Demande acceptée" : "Demande refusée";
                $enSubject = $params['isEligible'] == 'true' ? "Request accepted" : "Request refused";
            }elseif (isset($params['notificationCondition'])) {
                $condition = $params['notificationCondition'];
            } else {
                $condition = null;
            }

            if (isset($params['subConditions']['isEligibilityStudy']) && $params['subConditions']['isEligibilityStudy'] === true) { 
                $subConditions = [
                'isEligibilityStudy' => true, //l'envoie email est celui de l'étude de l'éligibilté
                ];
            }

            $dataMessage = [
                '$firstname' => $researcher->getFirstname(),
                '$lastname' => $researcher->getLastname(),
                '$applicationTitle' => $application->getTitle(),
                '$note' => $note,
                '$text' => $texte,
                '$cohortName' => $cohortName,
                '$status' => $application->getApplicationStatus()->getName(),
                '$enStatus' => $application->getApplicationStatus()->getNameEn(),
            ];
            if (isset($subject) && isset($enSubject)) {
                 $dataMessage['$subject'] = $subject . '/' . $enSubject . ' - Portail de demandes d\'accès aux données';
            }

            $this->notificationService->sendNotificationEmail($researcher->getEmail(),$idNotif, $dataMessage, null, $condition,$subConditions);
    }

     /*
    Send email to admins de la cohorte
    */
    public function sendNotificationEmailToAdmins(Application $application, int $idNotif){
           $title = $application->getTitle();
           $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
           $cohortName = $cohort->getName();
           $researcher = $application->getResearcher()->getUser();
           $userFirstname = $researcher->getFirstname();
           $userLastname = $researcher->getLastname();

           $cohort = $application->getCohortDatabase()?->getCohortDatabases()?->first()?->getCohort();

            if (!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }
            $admins = $this->userProfileRepository->getCohortAdministrators($cohort->getId());
            foreach ($admins as $adminProfile) {
                $user = $adminProfile->getUser();
                if (($user?->getId()!= $researcher->getId())) {
                    $forDataMan = false;
                    if ($application->getApplicationStatus()->getId() === ApplicationStatusesType::DATA_ACCESSIBLE) {
                    $forDataMan = true;
                    }
                        $dataMessageAdmin = [
                            '$firstname' => $user->getFirstName(),
                            '$lastname' => $user->getLastname(),
                            '$userFirstname' => $userFirstname,
                            '$userLastname' => $userLastname,
                            '$applicationTitle' => $title,
                            '$cohortName' => $cohortName,
                            '$status' => $application->getApplicationStatus()->getName(),
                            '$enStatus' => $application->getApplicationStatus()->getNameEn(),
                        ];
                        $this->notificationService->sendNotificationEmail($user->getEmail(), $idNotif, $dataMessageAdmin, null, $forDataMan);
                }
            }
    }

         
    /**
     * Send email to operator de la cohorte
     * @param Application $application
     * @param int $idNotif
     * @return void
     */
    public function sendNotificationEmailToOperator(Application $application, int $idNotif) : void
    {
           $title = $application->getTitle();
           $researcher = $application->getResearcher()->getUser();
           $cohort = $application->getCohortDatabase()?->getCohortDatabases()?->first()?->getCohort();
           $cohortObj = $this->applicationService->findCohort($application->getCohortDatabase());
           $cohortName = $cohortObj->getName();

            if (!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }
            $operators = $this->userProfileRepository->getOperatorsForApplication($application->getId());
            foreach ($operators as $adminProfile) {
                $user = $adminProfile->getUser();
                if (($user?->getId()!= $researcher->getId())) {
                        $dataMessageAdmin = [
                            '$firstname' => $user->getFirstName(),
                            '$lastname' => $user->getLastname(),
                            '$applicationTitle' => $title,
                            '$cohortName' => $cohortName,
                        ];
                        $this->notificationService->sendNotificationEmail($user->getEmail(), $idNotif, $dataMessageAdmin, null, null);
                }
            }
    }

         
    /**
     * Send email to dataman
     *
     * @param User $user
     * @param int $newStatus
     * @param Application $application
     * @return void
     */
    public function sendNotificationEmailToDataMan(User $user, int $newStatus, Application $application) : void
    {

        if ($newStatus === ApplicationStatusesType::INSTRUCTION) {
            $status = 'instruction';
            $enStatus = 'instruction';
        } elseif ($newStatus === ApplicationStatusesType::UNDER_REVIEW) {
            $status = 'évaluation';
            $enStatus = 'evaluation';
        } elseif ($newStatus === ApplicationStatusesType::DATA_ACCESSIBLE) {
            $status = 'transmission des données';
            $enStatus = 'data transmission';
        } else {
            $status = $enStatus =null;
        }
        $title = $application->getTitle();
        $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
        $cohortName = $cohort->getName();

        $condition = $newStatus;

        if ($user->isActive()) {
            $dataMessage = [
                '$firstname'  => $user->getFirstName(),
                '$lastname'  => $user->getLastName(),
                '$applicationTitle' => $title,
                '$cohortName' => $cohortName,
                '$status'  => $status,
                '$enStatus'  => $enStatus
            ];
            //Envoi d'email aux operateurs de la demande (cas non active)
            $this->notificationService->sendNotificationEmail($user->getEmail(), 6, $dataMessage, null, $condition);
        } else {
            $activationLink = sprintf(
                '%s?token=%s',
                $this->userVerificationUrl,
                $user->getResetToken()
            );
            $dataMessage = [
                '$firstname' => $user->getFirstName(),
                '$lastname' => $user->getLastname(),
                '$link' => $activationLink,
                '$cohortName' => $cohortName,
                '$status'  => $status,
                '$enStatus'  => $enStatus
            ];
            //Envoi d'email aux operateurs de la demande (cas user active)
            $this->notificationService->sendNotificationEmail($user->getEmail(), 7, $dataMessage, null, null);
        }
    }
    /**
     * Cette fonction retourne les profils d'un utilisateur par un rôle et utilisateur donné
     *
     * @param User $user
     * @param UserRoleEnum $role
     * @param boolean|null $isArchived
     * @return array
     */
    public function getUserProfilesByRole(User $user, UserRoleEnum $role, ?bool $isArchived = null): array
    {
        $criteria = [
            'user'   => $user,
            'role'  => $role->value,
        ];

        if ($isArchived !== null) {
            $criteria['isArchived'] = $isArchived;
        }

        return $this->entityManager->getRepository(UserProfile::class)->findBy($criteria);
    }

}
