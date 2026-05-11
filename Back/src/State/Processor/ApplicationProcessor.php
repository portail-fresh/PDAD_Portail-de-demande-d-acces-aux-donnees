<?php

namespace App\State\Processor;


use App\Entity\User;
use App\Entity\Theme;
use App\Entity\Tracker;
use App\Entity\Activity;
use App\Entity\Database;
use App\Entity\Document;
use App\Enum\UserRoleEnum;
use App\Entity\Application;
use App\Entity\Publication;
use App\Entity\UserProfile;
use App\Service\DoiService;
use App\Entity\DataCategory;
use App\Service\UserService;
use App\Service\GlobalService;
use App\DBAL\Types\TrackerType;
use App\Entity\ActivityDetails;
use App\Entity\ApplicationStep;
use App\Entity\PublicationType;
use App\Service\DocumentService;
use App\Entity\ApplicationStatus;
use App\Repository\UserRepository;
use App\Service\ApplicationService;
use ApiPlatform\Metadata\Operation;
use App\Entity\ActivityUserProfile;
use App\Service\NotificationService;
use App\Repository\TrackerRepository;
use App\Repository\ActivityRepository;
use App\DBAL\Types\DocumentContextType;
use App\Repository\CommitteeRepository;
use App\DBAL\Types\ApplicationStepsType;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\ApplicationRepository;
use App\Repository\PublicationRepository;
use App\DBAL\Types\ApplicationStatusesType;
use Symfony\Bundle\SecurityBundle\Security;
use App\Repository\ActivityDetailsRepository;
use App\Repository\ApplicationStepRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\ApplicationStatusRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\DBAL\Types\PublicationType as dbalPublicationType;
use App\Repository\TypeDocumentRepository;
use App\Service\ValidatorService;
use App\Service\WordGeneratorService;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class ApplicationProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack                   $requestStack,
        private readonly Security                       $security,
        private readonly GlobalService                  $globalService,
        private readonly DoiService                     $doiService,
        private readonly EntityManagerInterface         $em,
        private readonly DocumentService                $documentService,
        private readonly CommitteeRepository            $committeeRepository,
        private readonly ApplicationStatusRepository    $applicationStatusRepository,
        private readonly PublicationRepository          $publicationRepository,
        private readonly ActivityRepository        $activityRepository,
        private readonly ActivityDetailsRepository $activityDetailsRepository,
        private readonly UserRepository            $userRepository,
        private readonly ApplicationRepository     $applicationRepository,
        private readonly TypeDocumentRepository    $typeDocumentRepository,
        private readonly NotificationService       $notificationService,
        private readonly TrackerRepository         $trackerRepository,
        private readonly ApplicationStepRepository $applicationStepRepository,
        private readonly ParameterBagInterface     $parameters,
        private readonly WordGeneratorService      $wordGeneratorService,
        private readonly UserService               $userService,
        private readonly ValidatorService          $validatorService,
        private readonly ApplicationService        $applicationService,
        private readonly TranslatorInterface       $translator

    ) {}

    /**
     * @param User $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true) ?? [];
        $operationName = $operation->getName();
        $result = null;

        // Traitement pour chaque opération
        switch ($operationName) {
            case 'get-doi-reference':
                $result = $this->getDoiReference($requestData);
                break;
            case 'post-decision':
                $result = $this->postDecision($request);
                break;
            case 'assign-application':
                $result = $this->assignApplication($requestData, $request);
                break;
            case 'post-evaluation':
                $result = $this->postEvaluation($request);
                break;
            case 'post-complement':
                $result = $this->requestComplement($request);
                break;
            case 'eligibility-study':
                $result = $this->eligibilityStudy($request, $requestData);
                break;
            case 'send-to-evaluation':
                $result = $this->sendToEvaluation($request);
                break;
            case 'upsert-application':
                $result = $this->upsertApplication($request);
                break;
            case 'add-comment':
                $result = $this->addCommentByField($request);
                break;
            case 'resolve-comment':
                $result = $this->resolveComment($request);
                break;
            case 'confirm-data-transmission':
                $result = $this->confirmDataTransmission($request,  $requestData);
                break;
            case 'delete-application':
                $result = $this->deleteApplication($request);
                break;
            case 'send-comments':
                $result = $this->sendComments($request);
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
     * Traite l'enregistrement ou l'édition d'une nouvelle cohorte à partir des données fournies.
     */

    public function getDoiReference(array $requestData): JsonResponse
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

            // Récupération du nom de la publication depuis l'URL
            $doi = $requestData['doi'] ?? null;
            if (!$doi) {
                return new JsonResponse([
                    'message' => $this->translator->trans('application.get_doi_reference.missed_doi'),
                ], Response::HTTP_BAD_REQUEST);
            }

            $response = $this->doiService->fetchDoiReference($doi);
            if (
                !isset($response['message']) ||
                !isset($response['message']['title']) ||
                !is_array($response['message']['title']) ||
                empty($response['message']['title'][0])
            ) {
                return new JsonResponse([
                    'success' => false,
                    'error' => $this->translator->trans('application.get_doi_reference.missed_title')
                ], Response::HTTP_BAD_REQUEST);
            }

            $authors = $response['message']['author'] ?? [];
            $authorsList = [];
            foreach ($authors as $author) {
                $given = $author['given'] ?? '';
                $family = $author['family'] ?? '';
                $authorsList[] = trim("$given $family");
            }

            $authorsString = implode(', ', $authorsList);
            $data = [
                'doi' => $doi,
                'title' => $response['message']['title'][0],
                'type' => $response['message']['type'] ?? null,
                'publisher' => $response['message']['container-title'] ?? null,
                'authors' => $authorsList,
                'authorsString' => $authorsString,
            ];
            return new JsonResponse([
                'data' => $data,
                'message' => $this->translator->trans('application.get_doi_reference.success_title_return'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Valide ou refuse une demande d'application.
     * Cette action permet à un administrateur de prendre une décision sur une demande,
     * avec une note obligatoire et une pièce jointe optionnelle.
     *
     * @param Request $request La requête contenant la décision, la note et éventuellement une pièce jointe.
     * @return JsonResponse
     */
    public function postDecision(Request $request): JsonResponse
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

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $applicationId = $request->get('id');
            $isFavorable = $request->get('is_favorable');
            $note = $request->get('note');

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs isFavorable est manquant ou vide
            if (!isset($isFavorable)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.is_favorable')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs note est manquant ou vide
            if (empty($note)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.note')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->em->getRepository(Application::class)->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            /** @var \App\Entity\User $currentUser */
            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_ADMIN->value);

            // Vérifie si l'application a déjà été évaluée (approuvée ou rejetée)
            $currentStatus = $application->getApplicationStatus();

            if ($currentStatus && in_array($currentStatus->getId(), [ApplicationStatusesType::APPROVED, ApplicationStatusesType::REJECTED], true)) {
                return new JsonResponse([
                    'status' => Response::HTTP_OK,
                    'message' => $this->translator->trans('application.post_decision.decision_already_taken')
                ], Response::HTTP_OK);
            }

            // Récuperer la decision de l'admin
            $statusId = $isFavorable == 'true' ? ApplicationStatusesType::APPROVED : ApplicationStatusesType::REJECTED;
            $status = $this->em->getRepository(ApplicationStatus::class)->find($statusId);
            // Si status n'existe pas, retourner un message d'avertissement.
            if (!$status) {
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.status_not_found'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
            }

            // Mise à jour status
            $application->setApplicationStatus($status);

            // Mise à jour step
            $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_FIVE);
            $application->setStep($step);

            //  Création Activity
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->setApplication($application);
            $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::DECISION);
            $activity->setTracker($tracker);

            // création activity details pour le note
            $activityDetailsNote = new ActivityDetails();
            $activityDetailsNote->setPropertyKey('note');
            $activityDetailsNote->setPropertyValue($note);
            $activity->addActivityDetail($activityDetailsNote);
            // Récupération de la cohorte
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            if(!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }
            $uploadedFile = $request->files->get('document');
            if ($uploadedFile) {
                // création activity details pour le document
                $activityDetailsDocument = new ActivityDetails();
                $activityDetailsDocument->setPropertyKey('document');
                // Ajouter fichier avec les verification de type document
                if (!$this->documentService->verifyTypeDocument($uploadedFile)) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.file_type_not_supported')
                    ], Response::HTTP_BAD_REQUEST);
                }
              
                $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());

                $document = $this->documentService->addDocument($uploadedFile, DocumentContextType::DECISION, $internalTypeDocument);
                $activityDetailsDocument->setDocument($document);
                $activity->addActivityDetail($activityDetailsDocument);
            }

            if($isFavorable == 'true'){

                $publications = $this->publicationRepository->findByApplicationAndType($application, 2);

                $publicationValues = [];
                foreach ($publications as $publication) {
                    $publicationValues[$publication->getReference()] = $publication->getFieldValue();
                }

                $dataCategories = $application->getDataCategories() ?? null;
                $publicationValues['variables_interest_input'] = $dataCategories
                    ? array_map(fn($category) => $category->getName(), $dataCategories->toArray())
                    : [];
                $publicationValues['cohortName'] = $cohort->getName() ?? '';
                $publicationValues['cohortAcronym'] = $cohort->getAcronym() ?? '';
                $publicationValues['cohortSupervisors'] = $cohort->getResponsable() ?? '';
                // Nom de fichier sécurisé
                $rawTitle = $application->getTitle();
                $safeTitle = preg_replace('/[\/\\\\:*?"<>|]/', '', $rawTitle);
                $filename = 'Contrat-' . $safeTitle . '.docx';
                // Génération word à partir du html
                $outputFile = $this->wordGeneratorService->generateWordFromHtml($application, $safeTitle, $publicationValues);

                $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());
                // Convertir en UploadedFile pour le service d’upload
                $uploadedFile = new UploadedFile(
                    $outputFile,
                    $filename,
                    'application/pdf',
                    null,
                    true
                );
                $document = $this->documentService->addDocument($uploadedFile, DocumentContextType::APPLICATION_DOCUMENT_SPACE, $internalTypeDocument);
                // Ajout activiyé génération DAA
                $activityDaa = new Activity();
                $activityDaa->setCreatedBy($userProfile);
                $activityDaa->setApplication($application);

                $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::UPLOAD_DOCUMENT);
                $activityDaa->setTracker($tracker);

                $activityDetailsDocument = new ActivityDetails();
                $activityDetailsDocument->setPropertyKey('document');
                $activityDetailsDocument->setDocument($document);
                $activityDaa->addActivityDetail($activityDetailsDocument);

                $this->em->persist($activityDaa);
            }

            $this->em->persist($activity);
            $this->em->persist($application);
            $this->em->flush();
            
            // Envoi d'email au chercheur de la demande
            $params = [
                'isFavorable' => $isFavorable,
                'note' => $note
            ];
            $this->userService->sendNotificationEmailToResearcher($application,5,$params);
           
            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.post_decision.success_decision_sent')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse(['message' => $this->translator->trans('global.server_error') . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Gère l'assignation d’une demande.
     */

    public function assignApplication(array $requestData, Request $request): JsonResponse
    {
        try {
            // Authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            $userIds = $requestData['userIds'] ?? [];
            $committeeIds = $requestData['committeeIds'] ?? [];

            if (!is_array($userIds) || !is_array($committeeIds)) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('param_invalid.user_ids_committee_ids_array')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $applicationId = $request->attributes->get('id');
            if (!$applicationId) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('param_missing.request')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $application = $this->applicationRepository->find($applicationId);
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            /** @var \App\Entity\User $currentUser */
            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_ADMIN->value);

            $currentStatus = $application->getApplicationStatus();

            if (!in_array($currentStatus?->getId(),
            [ApplicationStatusesType::INSTRUCTION,
             ApplicationStatusesType::SUBMITTED,
             ApplicationStatusesType::UNDER_REVIEW,
             ApplicationStatusesType::INQUIRY_REQUESTED,
             ApplicationStatusesType::APPROVED,
             ApplicationStatusesType::DATA_ACCESSIBLE])) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.assign_application.invalid_status')],
                    Response::HTTP_BAD_REQUEST
                );
            }
            // Créer l'activité
            $activity = new Activity();
            $activity->setApplication($application);
            $activity->setCreatedBy($userProfile);

            // Mise a jour status + step
            $newStatus = $currentStatus?->getId();
            $newStep = $application->getStep()->getId();
            $tracker = null;

            switch ($newStatus) {
                case ApplicationStatusesType::INSTRUCTION:
                    $newStatus = ApplicationStatusesType::INSTRUCTION;
                    $newStep = ApplicationStepsType::STEP_THREE; // Insctruction
                    $tracker = $this->trackerRepository->find(TrackerType::INSTRUCTION_ASSIGNMENT);
                    break;
                case ApplicationStatusesType::SUBMITTED:
                case ApplicationStatusesType::UNDER_REVIEW:
                    $newStatus = ApplicationStatusesType::UNDER_REVIEW;
                    $newStep = ApplicationStepsType::STEP_FOUR; //Evaluation
                    $tracker = $this->trackerRepository->find(TrackerType::EVALUATION_ASSIGNMENT);
                    break;
                case ApplicationStatusesType::INQUIRY_REQUESTED:
                    $newStatus = ApplicationStatusesType::INSTRUCTION;
                    $newStep = ApplicationStepsType::STEP_THREE; // Insctruction
                    $tracker = $this->trackerRepository->find(TrackerType::INSTRUCTION_ASSIGNMENT);
                    break;
                case ApplicationStatusesType::APPROVED:
                case ApplicationStatusesType::DATA_ACCESSIBLE: //Assignement demande à un data manager
                    $newStatus = ApplicationStatusesType::DATA_ACCESSIBLE;
                    $newStep = ApplicationStepsType::STEP_SIX; //Mise à disposition
                    $tracker = $this->trackerRepository->find(TrackerType::PROVISION_ASSIGNMENT);
                    break;
            }

            $statusObj = $this->applicationStatusRepository->find($newStatus);
            if (!$statusObj) {
                throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
            }
            $stepObj = $this->applicationStepRepository->find($newStep);
           
            $application->setStep($stepObj);
            $application->setApplicationStatus($statusObj);
            $activity->setTracker($tracker);
            $application->setDraft(true);
            $allUsers = [];
            // Affecter les comités et récupérer les utilisateurs liés
            if (!empty($committeeIds)) {
                foreach ($committeeIds as $committeeId) {
                    $committee = $this->committeeRepository->find($committeeId);
                    if ($committee) {
                        $activity->addCommittee($committee); // idem
                    }

                    $commiteeUserProfiles = $committee->getCommitteeUserProfiles();
                    foreach ($commiteeUserProfiles as $commiteeUserProfile) {
                        /** @var \App\Entity\CommitteeUserProfile $commiteeUserProfile */
                        $userProfile = $commiteeUserProfile->getUserProfile();
                         /** @var \App\Entity\UserProfile $userProfile */
                        if(!$userProfile->isArchived()) {
                            $allUsers[] = $userProfile->getUser();
                        }
                    }
                }
            }
            $this->em->persist($activity);
            // Ajouter les utilisateurs manuels (userIds)
            if (!empty($userIds)) {
                foreach ($userIds as $userId) {
                    $user = $this->userRepository->findOneBy(['id' => $userId]);
                    if ($user) {
                        $allUsers[] = $user;
                    }
                }
            }

            // Éviter les doublons éventuels
            $allUsers = array_unique($allUsers, SORT_REGULAR);

            // Affecter les utilisateurs
            foreach ($allUsers as $user) {
                // récuperation le profile de l'intervenant a cette cohore
                $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
                $affectedUserProfile = $this->userService->findUserProfile($user, $cohort, UserRoleEnum::ROLE_OPERATOR, false);
                $activityUserProfile = new ActivityUserProfile();
                $activityUserProfile->setActivity($activity)->setAffectedTo($affectedUserProfile);
                $this->em->persist($activityUserProfile);
                $this->userService->sendNotificationEmailToDataMan($user,$newStatus,$application);
               
            }

            $this->em->flush();

            // Envoi d'email au chercheur de la demande
            if ($newStatus == ApplicationStatusesType::INSTRUCTION || $newStatus == ApplicationStatusesType::UNDER_REVIEW || $newStatus == ApplicationStatusesType::DATA_ACCESSIBLE) {
                $params['newStatus'] = $newStatus;
               
                $this->userService->sendNotificationEmailToResearcher($application,12,$params);

            }
            if ($newStatus == ApplicationStatusesType::DATA_ACCESSIBLE) {
                // Envoi d'email aux admins de la cohorte
                $this->userService->sendNotificationEmailToAdmins($application,14);
            }

            return new JsonResponse([
                'message' => $this->translator->trans('application.assign_application.success_assign_application')
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Valide ou refuse une demande d'application.
     * Cette action permet à un administrateur de prendre une décision sur une demande,
     * avec une note obligatoire et une pièce jointe optionnelle.
     *
     * @param Request $request La requête contenant la décision, la note et éventuellement une pièce jointe.
     * @return JsonResponse
     */
    public function postEvaluation(Request $request): JsonResponse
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

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $applicationId = $request->get('id');
            $note = $request->get('note');
            $isFavorable = $request->get('is_favorable');

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs isFavorable est manquant ou vide
            if (empty($isFavorable)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.is_favorable')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs note est manquant ou vide
            if (empty($note)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.note')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->em->getRepository(Application::class)->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }

            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            /** @var \App\Entity\User $currentUser */
            $userProfile = $this->userService->findUserProfile($currentUser, $cohort, UserRoleEnum::ROLE_OPERATOR);
            $currentStatus = $application->getApplicationStatus();
            if ($currentStatus && in_array($currentStatus->getId(), [ApplicationStatusesType::APPROVED, ApplicationStatusesType::REJECTED], true)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('application.post_evaluation.already_decided')
                ], Response::HTTP_OK);
            }
            $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::EVALUATION);

            $assignmentTracker = $this->em->getRepository(Tracker::class)->find(TrackerType::EVALUATION_ASSIGNMENT);
            // Vérifie si l'utilisateur a déjà évalué cette demande
            $relatedAssignmentActivity = $this->activityRepository->findAssignmentActivityByUserAndTrackerAndApp($userProfile, $assignmentTracker, $application);
            if (!$relatedAssignmentActivity) {
                return new JsonResponse([
                    'message' => $this->translator->trans('application.post_evaluation.no_assignment')
                ], Response::HTTP_OK);
            }

            $existingEvaluationActivityDetail = $this->activityDetailsRepository->findEvaluationDetailLinkedToAssignment($relatedAssignmentActivity,  $userProfile);

            if ($existingEvaluationActivityDetail) {
                return new JsonResponse([
                    'message' => $this->translator->trans('application.post_evaluation.already_evaluated')
                ], Response::HTTP_OK);
            }

            //  Création Activity
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->setApplication($application);
            $activity->setTracker($tracker);

            // Création activity details pour le note
            $activityDetailsNote = new ActivityDetails();
            $activityDetailsNote->setPropertyKey('note');
            $activityDetailsNote->setPropertyValue($note);
            $activity->addActivityDetail($activityDetailsNote);
            $this->em->persist($activityDetailsNote);

            // Création activity details pour tracer id assignement
            $activityDetailsAssignment = new ActivityDetails();
            $activityDetailsAssignment->setPropertyKey('assignment');
            $activityDetailsAssignment->setPropertyValue($relatedAssignmentActivity->getId());
            $activity->addActivityDetail($activityDetailsAssignment);
            $this->em->persist($activityDetailsAssignment);

            $uploadedFile = $request->files->get('document');
            if ($uploadedFile) {
                // Création activity details pour le document
                $activityDetailsDocument = new ActivityDetails();
                $activityDetailsDocument->setPropertyKey('document');
                // Ajouter fichier avec les verification de type document
                if (!$this->documentService->verifyTypeDocument($uploadedFile)) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.file_type_not_supported')
                    ], Response::HTTP_BAD_REQUEST);
                }
                $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());
                $document = $this->documentService->addDocument($uploadedFile, DocumentContextType::EVALUATION, $internalTypeDocument);
                $activityDetailsDocument->setDocument($document);
                $activity->addActivityDetail($activityDetailsDocument);
            }

            // Création activity details pour is_favorable
            $isFavorable = $isFavorable == 'true' ? 'Favorable' : 'Défavorable';
            $activityDetailsIsFavorable = new ActivityDetails();
            $activityDetailsIsFavorable->setPropertyKey('is_favorable');
            $activityDetailsIsFavorable->setPropertyValue($isFavorable);
            $activity->addActivityDetail($activityDetailsIsFavorable);

            $this->em->persist($activity);
            $this->em->flush();

            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.post_evaluation.success')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse(['message' => $this->translator->trans('global.server_error') . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Permet de demander de complément de documents pour une demande en évaluation
     *
     * @param Request $request La requête contenant la demande.
     * @return JsonResponse
     */
    public function requestComplement(Request $request): JsonResponse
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
                return new JsonResponse(
                    [
                        'message' => $this->translator->trans('global.user_unauthorized')
                    ],
                    Response::HTTP_UNAUTHORIZED
                );
            }
            // ajout verification token
            $currentUser = $this->security->getUser();
            $applicationId = $request->get(key: 'id');
            // Récupération du message à partir des paramètres de la requête
            $texte = $request->get('text');

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs note est manquant ou vide
            if (empty($texte)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.text')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->em->getRepository(Application::class)->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_ADMIN->value);
            $currentStatus = $application->getApplicationStatus();
            if ($currentStatus !== null && $currentStatus->getId() !== 4) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.post_complement.invalid_status')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $statusObj = $this->applicationStatusRepository->find(5);
             if (!$statusObj) {
                    throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
            }
            $application->setApplicationStatus($statusObj);
            // Modification du step : Instruction de la demande
            $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_THREE);
            $application->setStep($step);
            $application->setDraft(true);

            // création activity details
            $activityDetails = new ActivityDetails();
            $activityDetails->setPropertyKey('note');
            $activityDetails->setPropertyValue($texte);

            //  Création Activity
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->addActivityDetail($activityDetails);
            $activity->setApplication($application);
            $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::SUPPLEMENT_REQUIREMENT);
            $activity->setTracker($tracker);

            $this->em->persist($activity);
            $this->em->persist($application);
            $this->em->flush();

            // Envoi d'email au chercheur de la demande
            $params['text'] = $texte;
            $this->userService->sendNotificationEmailToResearcher($application,15,$params);
            
            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.post_complement.success')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Traite l'éligibilité d'une demande et envoyer un email au chercheur
     * @return JsonResponse
     */
    public function eligibilityStudy(Request $request, array $requestData): JsonResponse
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

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $applicationId = $request->get(key: 'id');
            $isEligible = (bool)$requestData['is_eligible'];
            $newStatus = ApplicationStatusesType::INSTRUCTION;
            $note = $requestData['note'];

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs note est manquant ou vide
            if (empty($note)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.note')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->applicationRepository->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.

            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }

            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_ADMIN->value);
            // Mise a jour champ eligible
            $application->setEligible($isEligible);
            $statusObj = $this->applicationStatusRepository->find($newStatus);
             if (!$statusObj) {
                    throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
            }
            $application->setApplicationStatus($statusObj);

            $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_THREE);
            $application->setStep($step);
            $application->setDraft(true);

            // Création Activity
            $tracker = $this->trackerRepository->find(TrackerType::ELIGIBILITY_STUDY);
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->setApplication(application: $application);
            $activity->setTracker($tracker);

            // Création activity details pour eligibility
            $activityDetailsEligibility = new ActivityDetails();
            $activityDetailsEligibility->setPropertyKey('is_eligible');
            $activityDetailsEligibility->setPropertyValue($isEligible ? 'eligible' : 'non eligible');
            $activity->addActivityDetail($activityDetailsEligibility);

            // Création activity details pour le note
            $activityDetailsNote = new ActivityDetails();
            $activityDetailsNote->setPropertyKey('note');
            $activityDetailsNote->setPropertyValue($note);
            $activity->addActivityDetail($activityDetailsNote);

            $this->em->persist($activity);
            $this->em->flush();

            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.eligibility_study')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Passer une demande à l'evaluation
     * @return JsonResponse
     */
    public function sendToEvaluation(Request $request): JsonResponse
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

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $applicationId = $request->get(key: 'id');

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->em->getRepository(Application::class)->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            $locale = $request->headers->get('accept-language') ?? 'fr';

            // charger les fichiers JSON et YAML
            $jsonFile = $this->parameters->get('app.json_file_path');

            if (!file_exists($jsonFile)) {
                return new JsonResponse(['error' => 'JSON n\'existe pas'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            // lire le fichier JSON
            $jsonData = json_decode(file_get_contents($jsonFile), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse(['error' => 'format JSON invalid'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            $missedApplicationFields = $this->applicationService->getMissedApplicationFields($application, $jsonData, $locale);

            // Si des champs obligatoires sont manquants
            if (!empty($missedApplicationFields)) {
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('application.cant_send_to_evaluation'),
                        "missingFields" => $missedApplicationFields // renvoyer la liste des champs manquants
                    ],
                    Response::HTTP_BAD_REQUEST
                );
            }
        

            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_ADMIN->value);
            // Modification du status
            $status = $this->em->getRepository(ApplicationStatus::class)->find(ApplicationStatusesType::UNDER_REVIEW);
             if (!$status) {
                throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
            }
            $application->setApplicationStatus($status);

            // Modification du step
            $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_FOUR);
            $application->setStep($step);

            //  Création Activity
            $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::SEND_TO_EVALUATION);
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->setApplication($application);
            $activity->setTracker($tracker);

            $this->em->persist($activity);
            $this->em->flush();


            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.send_to_evaluation')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    
    /**
     * Cette fonction permet l'ajout ou la modification d'une demande
     * @param Request $request
     * @return JsonResponse
     */
    public function upsertApplication(Request $request): JsonResponse
    {
        try {

            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            // récupération et validation de données
            $publicationsJson = $request->request->get('publications');
            $publications = json_decode($publicationsJson, true);

            if (!is_array($publications)) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.upsert_application.invalid_publications_json')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $errors = [];
            foreach ($publications as $publication) {
                if (($publication['fieldType'] ?? null) === 'textarea') {
                    $reference = $publication['reference'] ?? '';
                    $value = trim((string)($publication['fieldValue'] ?? ''));

                    $maxLength = $this->parameters->get('app.limit_caractere');
                    if (mb_strlen($value, 'UTF-8') > $maxLength) {
                         $errors[] = $this->translator->trans(
                            'application.upsert_application.field_too_long',
                            [
                                '%field%' => $reference,
                                '%max%' => $maxLength,
                            ]
                        );
                    }
                 }
            }

            if (!empty($errors)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('application.upsert_application.invalid_length_constraints'),
                    'errors' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            $applicationId = $request->get('id');
            $isNew = !$applicationId;
            $isDraft = $request->get('is_draft', "false");
            $hasNewVariablesInterestFile = $request->files->get('document_variables_interest_file') !== null;

            // récuperation et creation de l'application
            if ($applicationId) {
                $application = $this->em->getRepository(Application::class)->find($applicationId);
                if (!$application) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.application_not_found')],
                        Response::HTTP_NOT_FOUND
                    );
                }
                $this->cleanExistingApplicationData($application, $hasNewVariablesInterestFile);
            } else {
                $application = new Application();
            }

            // traitement des publications
            $database = $this->createPublication($application, $publications, $request);
            $this->em->flush();
            $userProfile = $this->userService->searchUserProfile($currentUser, $database, UserRoleEnum::ROLE_RESEARCHER->value);
            $application->setResearcher($userProfile);

            if ($isNew) {
                $status = $this->em->getRepository(ApplicationStatus::class)->find(ApplicationStatusesType::NEW_DEMAND);
                 if (!$status) {
                     throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
                }
                $application->setApplicationStatus($status);

                $this->em->persist($application);
                $this->em->flush();

            }
            // update la référence maintenant que l'ID existe
            $databaseName = $application->getCohortDatabase()?->getName() ?? 'BASE';
            $application->setReference($databaseName . '-' . $application->getId());
            $this->finalizeApplication($application, $isDraft);

            $this->em->flush();

            $this->sendNotifications($application);


            // === 11. RÉPONSE ===
            $message = $application->isDraft()
                ? $this->translator->trans('application.upsert_application.application_draft_saved')
                : $this->translator->trans('application.upsert_application.application_sent');

            $response = [
                "message" => $message,
            ];
            
            if ($application->isDraft()) { $response["id_application"] = $application->getId(); }

            return new JsonResponse($response, Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Cette méthode permet de supprimer les données liés à une demande en cas de modification
     *
     * @param Application $application
     * @param bool $hasNewVariablesInterestFile
     * @return void
     */
    private function cleanExistingApplicationData(Application $application, bool $hasNewVariablesInterestFile): void
    {
        // Supprimer les thèmes liés
        foreach ($application->getThemes() as $oldTheme) {
            $application->removeTheme($oldTheme);
        }

        // Supprimer les catégories liées
        foreach ($application->getDataCategories() as $oldCategory) {
            $application->removeDataCategory($oldCategory);
        }

        // Supprimer les publications de type RESPONSE
        foreach ($application->getPublications() as $oldPub) {
            if ($oldPub->getType()->getId() === dbalPublicationType::RESPONSE) {
                $isVariablesInterestFile = $oldPub->getReference() === 'variables_interest_file'
                    && $oldPub->getFieldValue() === 'document_variables_interest_file';

                if (!$isVariablesInterestFile || ($isVariablesInterestFile && $hasNewVariablesInterestFile)) {
                    $application->removePublication($oldPub);
                    $this->em->remove($oldPub);
                }
            }
        }
    }
    
    /**
     * Cette méthode permet la création des publications liés à la demande selon leur référence
     * @param Application $application
     * @param array $publications
     * @param Request $request
     * @return Database
     */
    private function createPublication(Application $application, array $publications, Request $request): ?Database
    {
        $database = null;

        foreach ($publications as $publication) {
            $value = $publication['fieldValue'];
            $reference = $publication['reference'];
            $fieldType = $publication['fieldType'];

            switch ($reference) {
                case 'title_complet':
                    $application->setTitle($value);
                    break;

                case 'title_acronym':
                    $application->setAcronym($value);
                    break;

                case 'choice_data_base':
                    $database = $this->em->getRepository(Database::class)->find($value);
                    if ($database) {
                        $application->setCohortDatabase($database);
                    }
                    break;

                case 'project_theme':
                    $themesIds = explode(",", $value);
                    foreach ($themesIds as $themeId) {
                        $theme = $this->em->getRepository(Theme::class)->find($themeId);
                        if ($theme) {
                            $application->addTheme($theme);
                        }
                    }
                    break;

                case 'variables_interest_input':
                    $categoryIds = explode(",", $value);
                    foreach ($categoryIds as $categoryId) {
                        $category = $this->em->getRepository(DataCategory::class)->find($categoryId);
                        if ($category) {
                            $application->addDataCategory($category);
                        }
                    }
                    break;

                default:
                    $this->defaultPublication($application, $reference, $fieldType, $value, $request);
                    break;
            }
        }

        return $database;
    }
    
    /**
     * Cette méthode permet la création des publications liés à la demande(la publication peut être une réponse à un champ ou un commentaire)
     *
     * @param Application $application
     * @param string $reference
     * @param string $fieldType
     * @param string $value
     * @param Request $request
     *
     * @return void
     */
    private function defaultPublication(Application $application, string $reference, string $fieldType, string $value, Request $request): void
    {
        if ($fieldType === 'file') {
            if ($value === '') {
                foreach ($application->getPublications() as $oldPub) {
                    if ($oldPub->getReference() === $reference) {
                        // Supprimer les documents liés
                        foreach ($oldPub->getDocuments() as $document) {
                            $oldPub->removeDocument($document);
                            $this->documentService->deleteDocumentAndEntity($document);
                            $this->em->remove($document);
                        }

                        // Supprimer la publication
                        $application->removePublication($oldPub);
                        $this->em->remove($oldPub);
                    }
                }
                return;
            }

            $uploadedFile = $request->files->get('document_' . $reference);
            $duplicatedFileDocumentId = $request->get('document_duplicate_' . $reference, null);

            if (!$uploadedFile && !$duplicatedFileDocumentId) {
                return;
            }

            $publicationEntity = new Publication();
            $publicationEntity->setReference($reference);
            $publicationEntity->setFieldType($fieldType);
            $publicationEntity->setFieldValue($value);
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            if (!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }
            // Récupération du type document interne de la cohorte
            $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());
            if ($uploadedFile) {
                $document = $this->documentService->addDocument($uploadedFile, DocumentContextType::PUBLICATION, $internalTypeDocument);
                $publicationEntity->addDocument($document);
            }

            if ($duplicatedFileDocumentId) {
                $originDocument = $this->em->getRepository(Document::class)->find($duplicatedFileDocumentId);
                if ($originDocument) {
                    $copyDocument = $this->documentService->copyDocument($originDocument, $internalTypeDocument);
                    $publicationEntity->addDocument($copyDocument);
                }
            }

            $this->addPublicationToApplication($application, $publicationEntity);
        } else {
            $publicationEntity = new Publication();
            // Vérification de la non contenance des caractères spéciaux pour nom et prénom à l'exception du (-)
            if (str_contains($reference, 'firstname') && $value !== '') {
                $this->validatorService->validateField($value, $this->translator->trans('fields.firstName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
            }
            if (str_contains($reference, 'lastName') && $value !== '') {
                $this->validatorService->validateField($value, $this->translator->trans('fields.lastName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
            }

            $publicationEntity->setReference($reference);
            $publicationEntity->setFieldType($fieldType);
            $publicationEntity->setFieldValue($value);

            $this->addPublicationToApplication($application, $publicationEntity);
        }
    }
    
    /**
     * Method addPublicationToApplication
     *
     * @param Application $application
     * @param Publication $publicationEntity
     *
     * @return void
     */
    private function addPublicationToApplication(Application $application, Publication $publicationEntity): void
    {
        $publicationType = $this->em->getRepository(PublicationType::class)->find(dbalPublicationType::RESPONSE);
        $publicationEntity->setType($publicationType);
        $application->addPublication($publicationEntity);
        $this->em->persist($application);
        $this->em->persist($publicationEntity);
    }

    private function finalizeApplication(Application $application, string $isDraft): void
    {
        $isDraftBool = $isDraft === "false" ? false : true;
        $application->setDraft($isDraftBool);

        if ($isDraftBool) {
            if ($application->getApplicationStatus()->getId() == ApplicationStatusesType::NEW_DEMAND) {
                $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_ONE);
                $application->setStep($step);
            }
        } else {
            if ($application->getApplicationStatus()->getId() == ApplicationStatusesType::NEW_DEMAND) {
                $step = $this->em->getRepository(ApplicationStep::class)->find(ApplicationStepsType::STEP_TWO);
                $application->setStep($step);
                $application->setSubmissionDate(new \DateTimeImmutable());
            } else {
                $status = $this->em->getRepository(ApplicationStatus::class)->find(ApplicationStatusesType::SUBMITTED);
                if (!$status) {
                     throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
                }
                $application->setApplicationStatus($status);
            }
        }
    }

    private function sendNotifications(Application $application): void
    {
        if ($application->isDraft()) {
            return;
        }
       
        if ($application->getApplicationStatus()->getId() == ApplicationStatusesType::NEW_DEMAND) {
            $this->userService->sendNotificationEmailToAdmins($application,13);
        } elseif ($application->getApplicationStatus()->getId() == ApplicationStatusesType::SUBMITTED) {
            $this->userService->sendNotificationEmailToAdmins($application,17);
        } else {
           $this->userService->sendNotificationEmailToAdmins($application,14);
        }

        // Envoi d'email au chercheur de la demande
        if ($application->getApplicationStatus()->getId() == ApplicationStatusesType::NEW_DEMAND) {
            $this->userService->sendNotificationEmailToResearcher($application,20);

        } elseif ($application->getApplicationStatus()->getId() == ApplicationStatusesType::SUBMITTED) {
            $this->userService->sendNotificationEmailToResearcher($application,21);
        }
    }


    /**
     * Cette fonction permet l'ajout d'un commentaire par champ)
     * @param Request $request
     * @return JsonResponse
     */
    public function addCommentByField(Request $request): JsonResponse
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
            // Récuperer les données
            $applicationId = $request->get(key: 'applicationId');
            $application = null;
            if ($applicationId) {
                $application = $this->em->getRepository(Application::class)->find($applicationId);
                if (!$application) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.application_not_found')],
                        Response::HTTP_NOT_FOUND
                    );
                }
            }

            // Récupérer des attributs
            $value = $request->request->get('fieldValue');
            $reference = $request->request->get('reference');
            $fieldType = $request->request->get('fieldType');

            $commentPublication = new Publication();
            $commentPublication->setReference($reference);
            $commentPublication->setFieldType($fieldType);
            $commentPublication->setFieldValue($value);
            /** @var \App\Entity\User $currentUser */
            $commentPublication->setUser($currentUser);
            $commentPublication->setIsResolved(false);
            $commentPublication->setStatus('pending');
            $publicationType = $this->em->getRepository(PublicationType::class)->find(dbalPublicationType::COMMENT);
            $commentPublication->setType($publicationType);
            $application->addPublication($commentPublication);
            $this->em->persist($commentPublication);

            $this->em->flush();

            // Retourner un message de succès.
            return new JsonResponse(
                [
                    "message" => $this->translator->trans('application.add_comment')
                ],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Cette fonction permet de résoudre un commentaire par son id ou la totalité des commentaires par référence du champ
     * @param Request $request
     * @return JsonResponse
     */
    public function resolveComment(Request $request): JsonResponse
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
            // Récuperer les données
            $applicationId = $request->get(key: 'id');
            $commentId = $request->get(key: 'commentId');
            $reference = $request->get(key: 'reference');
            if ($commentId) {
                // Résolution par commentaire
                $comment = $this->publicationRepository->find($commentId);
                if (!$comment) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('global.comment_not_found')],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                $comment->setIsResolved(true);
            } else {
                if (!$reference) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.resolve_comment.reference_required')],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                if (!$applicationId) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.application_id_required')],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                $application = $this->applicationRepository->find($applicationId);
                if (!$application) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.application_not_found')],
                        Response::HTTP_NOT_FOUND
                    );
                }
                // Résolution de la totalité des commentaires par référence
                $comments = $this->publicationRepository->findBy([
                    'reference' => $reference,
                    'application' => $application,
                    'type' => \App\DBAL\Types\PublicationType::COMMENT
                ]);
                if (!$comments) {
                    return new JsonResponse(
                        ['message' => $this->translator->trans('application.resolve_comment.no_comments_found')],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                foreach ($comments as $comment) {
                    $comment->setIsResolved(true);
                }
            }

            $this->em->flush();
            // Retourner un message de succès.
            return new JsonResponse(
                [
                    "message" => $this->translator->trans('application.resolve_comment.comments_resolved')
                ],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Met à jour une application en la marquant comme "Données transmises".
     *
     * Cette action est déclenchée par un data manager.
     */
    public function confirmDataTransmission(Request $request, array $requestData): JsonResponse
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

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $applicationId = $request->get('id');
            $transmitteDataAt = $requestData['transmitteDataAt'];

            // Vérifier si l'ID est manquant ou vide
            if (empty($applicationId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Vérifier si le champs transmitteDataAt est manquant ou vide
            if (empty($transmitteDataAt)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => 'Le paramètre "transmitteDataAt" est manquant.'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Tente de parser la date pour la verification du date
            try {
                $transmitteDataAtDateTime = new \DateTimeImmutable($transmitteDataAt);
            } catch (\Exception $e) {
                return new JsonResponse([
                    'message' => $this->translator->trans('param_invalid.transmitted_at')
                ], Response::HTTP_BAD_REQUEST);
            }

            $application = $this->em->getRepository(Application::class)->find($applicationId);
            // Si l'application n'existe pas, retourner un message d'avertissement.
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }

            $userProfile = $this->userService->searchUserProfile($currentUser, $application->getCohortDatabase(), UserRoleEnum::ROLE_OPERATOR->value);

            // Mise à jour status et date
            $status = $this->em->getRepository(ApplicationStatus::class)->find(ApplicationStatusesType::DATA_TRANSMITTED);
             if (!$status) {
                throw new BadRequestHttpException($this->translator->trans('global.status_not_found'));
            }
            $application->setApplicationStatus($status);
            $application->setTransmittedDataDate($transmitteDataAtDateTime);

            //  Création Activity
            $activity = new Activity();
            $activity->setCreatedBy($userProfile);
            $activity->setApplication($application);
            $tracker = $this->trackerRepository->find(TrackerType::CONFIRM_DATA_TRASMITTED);
            $activity->setTracker($tracker);

            $this->em->persist($activity);
            $this->em->flush();
            
            $applicationResearcher = $application->getResearcher()->getUser();
              /** @var \App\Entity\User $currentUser */
            $researcherReceiver = $applicationResearcher->getId() != $currentUser->getId() ? $application->getResearcher() : null;
            $notificationCondition = $researcherReceiver ? 1 : 0;
            $params = [
                'notificationCondition' => $notificationCondition
            ];

            // Envoi d'email au chercheur de la demande
            $this->userService->sendNotificationEmailToResearcher($application,16,$params);

            // Envoi d'email aux adminx de la cohorte
            $this->userService->sendNotificationEmailToAdmins($application,16);

            // Retourner un message de succès.
            return new JsonResponse(
                [
                    "message" => $this->translator->trans('application.confirm_data_transmission')
                ],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Supprime l'application si l'utilisateur en est le propriétaire et si elle est encore à l'état de brouillon.
     */
    public function deleteApplication(Request $request): JsonResponse
    {
        try {
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupérer l'ID de la demande
            $applicationId = $request->get('id');
            if (!$applicationId) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_id_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $application = $this->applicationRepository->find($applicationId);
            if (!$application) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.application_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            /** @var \App\Entity\User $currentUser */
            $user = $this->userRepository->find($currentUser->getId());
            $researcherId = $application->getResearcher()->getId();

            // Extraire tous les IDs des profils utilisateur
            $userProfileIds = array_map(fn($profile) => $profile->getId(), $user->getUserProfiles()->toArray());

            // Vérifier si le researcherId n'est pas parmi eux
            if (!in_array($researcherId, $userProfileIds)) {
                // Le chercheur n'est pas parmi les profils de l'utilisateur
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.delete_application.researcher_not_authorized')],
                    Response::HTTP_FORBIDDEN
                );
            }

            // Vérifier si la demande est encore en brouillon pour la supprimer
            if ($application->isDraft() === false) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('application.delete_application.application_draft_not_allowed')],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $this->em->remove($application);
            $this->em->flush();
            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.delete_application.application_removed')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            // Gérer les exceptions et retourner une réponse d'erreur générique
            return new JsonResponse(
                ["message" => $this->translator->trans('global.error_occurred') . $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

        
    /**
     * Cette fonction permet de changer le statut des commentaires et d'envoyer les emails associés
     * @param Request $request
     * @return JsonResponse
     */
    public function sendComments(Request $request): JsonResponse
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
            $publications = [];
            $applicationId = intval($request->get('applicationId'));
            // Vérifier si la clé existe et n'est pas "commentIds"
            if (!$applicationId) {
                  return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('global.param_missing.application_id_required')
                    ], Response::HTTP_NOT_FOUND);
            }

            $application = $this->applicationRepository->findOneBy(['id' => $applicationId]);
            if(!$application) {
                 return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('global.comment_not_found')
                    ], Response::HTTP_NOT_FOUND);
            }
            // Récupération des commentaires(publication de type commentaire ayant le statut en attente)
            $publications = $this->publicationRepository->findBy([
                'application' => $application,
                'status' => 'pending'
                ]
            );

            // Modification statut de chaque publication
            foreach ($publications as $publication) {
                /** @var Publication $publication */
                $publication->setStatus('sent');
            }

            $this->em->flush();

            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            $cohortName = $cohort->getName();

            // Envoi d'email aux utilisateurs concernés (chercheur si c'est pas lui qui met le commentaire, operators assignés et administrateurs de la cohorte)
            $applicationResearcher = $application->getResearcher()->getUser();
            /** @var \App\Entity\User $currentUser */
            $researcherReceiver = $applicationResearcher->getId() != $currentUser->getId() ? $application->getResearcher() : null;
            $notificationCondition = $researcherReceiver ? 1 : 0;
            $receivers = $this->userService->collectReceiverProfiles($application, $researcherReceiver);
            foreach ($receivers as $receiverProfile) {
                $user = $receiverProfile->getUser();
                /** @var \App\Entity\User $currentUser */
                if($user->getId() != $currentUser->getId()) {
                    $dataMessage = [
                        '$firstname' => $user->getFirstName(),
                        '$lastname' => $user->getLastname(),
                        '$applicationTitle' => $application->getTitle(),
                        '$cohortName' => $cohortName,
                    ];
                    $this->notificationService->sendNotificationEmail($user->getEmail(), 24, $dataMessage, null, $notificationCondition);
                }
            }
            
            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('application.post_comments.success_comments_sent')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
