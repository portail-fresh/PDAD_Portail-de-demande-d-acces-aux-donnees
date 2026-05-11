<?php

namespace App\State\Provider;

use App\Entity\Document;
use App\Enum\UserRoleEnum;
use App\Entity\Application;
use App\Entity\UserProfile;
use App\Service\UserService;
use Doctrine\DBAL\Exception;
use App\Service\GlobalService;
use App\DBAL\Types\TrackerType;
use App\Service\DocumentService;
use App\Service\CsvExportService;
use ApiPlatform\Metadata\Operation;
use App\Service\ApplicationService;
use App\Service\PdfGeneratorService;
use App\Repository\TrackerRepository;
use App\Repository\MessageRepository;
use App\Repository\ActivityRepository;
use ApiPlatform\State\ProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ApplicationRepository;
use App\Repository\PublicationRepository;
use App\Repository\UserProfileRepository;
use Symfony\Bundle\SecurityBundle\Security;
use App\DBAL\Types\ApplicationStatusesType;
use App\Repository\ApplicationStepRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\UserProfileMessageRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class ApplicationProvider implements ProviderInterface
{


    public function __construct(
        private RequestStack                 $requestStack,
        private Security                     $security,
        private GlobalService                $globalService,
        private ApplicationStepRepository    $applicationStepRepository,
        private ApplicationRepository        $applicationRepository,
        private ActivityRepository           $activityRepository,
        private TrackerRepository            $trackerRepository,
        private EntityManagerInterface       $entityManager,
        private CsvExportService             $csvExportService,
        private PdfGeneratorService          $pdfGeneratorService,
        private PublicationRepository        $publicationRepository,
        private UserProfileRepository        $userProfileRepository,
        private ApplicationService           $applicationService,
        private DocumentService              $documentService,
        private MessageRepository            $messageRepository,
        private UserProfileMessageRepository  $userProfileMessageRepository,
        private ParameterBagInterface        $parameters,
        private TranslatorInterface          $translator,
        private UserService                  $userService,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();
        $result = null;

        // Traitement pour chaque opération
        switch ($operationName) {

            case 'list-applications':
                $result = $this->provideApplications($request);
                break;
            case 'my-applications':
                $result = $this->provideMyApplications($request);
                break;

            case 'application-steps':
                $result = $this->provideApplicationSteps($request);
                break;

            case 'evaluation-details':
                $result = $this->provideApplicationEvaluationDetails($request);
                break;

            case 'decision-details':
                $result = $this->provideApplicationDecisionDetails($request);
                break;

            case 'list-evaluation':
            case 'list-complement':
                $type = $operationName === 'list-evaluation' ? 'EVALUATION' : 'SUPPLEMENT_REQUIREMENT';
                $result = $this->getEvaluationOrComplementList($request, $type);
                break;
            case 'admin-export-application':
                $result =  $this->exportListApplication($request);
                break;

            case 'last-complement':
                $result = $this->getLastComplement($request);
                break;

            case 'application-details':
                $result = $request->get('compact') === 'true'
                    ? $this->getApplicationCompactDetails($request)
                    : $this->getApplicationDetails($request);
                break;
            case 'export-application-pdf':
                $result = $this->exportApplicationAsPdf($request);
                break;

            case 'application-messages-list':
                $result = $this->provideApplicationMessages($request);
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
     * Retourne la liste des demandes par role user connecté
     * @param Request $request
     * @return JsonResponse
     */
    public function provideApplications(Request $request): JsonResponse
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
            $userProfiles = $this->entityManager->getRepository(UserProfile::class)->findBy(['user' => $currentUser]);

            // Construire un tableau des parametres
            $parameters = [
                'userProfiles' => $userProfiles,
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
                'locale' => $request->headers->get('accept-language') ?? 'fr',
            ];

            $applications = $this->applicationRepository->getApplicationListByRole($parameters);

            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($applications, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Retourne la liste des demandes par user connecté
     * @param Request $request
     * @return JsonResponse
     */
    public function provideMyApplications(Request $request): JsonResponse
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
                return new JsonResponse(
                    ['message' => $this->translator->trans('global.user_not_authenticated')],
                    Response::HTTP_UNAUTHORIZED
                );
            }
            /** @var \App\Entity\User $currentUser */
            $applications = $this->applicationRepository->getApplicationsForCurrentUser($currentUser);

            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($applications, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(
                ['message' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * @return JsonResponse
     * Cette fonction retourne les étapes que peut prendre une demande
     */
    public function provideApplicationSteps(Request $request): JsonResponse
    {
        try {

            $applicationId = $request->get('id') ?? null;
            $locale = $request->headers->get('accept-language') ?? 'fr';
            $application = null;
            if ($applicationId) {
                $application = $this->applicationRepository->find($applicationId);
                if (!$application) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('global.request_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
                // Récupération des détails des étapes (dates) pour la demande
                $stepDates = $this->applicationService->getApplicationStepDetails($application);
                $indexedStepDates = array_values($stepDates);
            }

            $steps = $this->applicationStepRepository->findAll();
            $data = [];

            // Construction du tableau de données enrichies avec les dates associées à chaque étape si application est définie
            foreach ($steps as $index => $step) {

                $rawDate = $indexedStepDates[$index] ?? null;
                $stepDescription = $locale === 'fr' ? $step->getDescription() : $step->getDescriptionEn();
                // Si l'application est en statut "INQUIRY_REQUESTED" et la description est "Analyse approfondie",
                // on change dynamiquement la description.

                if (
                    $applicationId &&
                    $application->getApplicationStatus()->getId() === ApplicationStatusesType::INQUIRY_REQUESTED &&
                    $step->getDescription() === 'Analyse approfondie'
                ) {
                    $stepDescription = $this->translator->trans('application.steps.resubmission_request');
                }

                $data['steps'][] = [
                    'id' => $step->getId(),
                    'name' => $locale === 'fr' ? $step->getName() : $step->getNameEn(),
                    'description' => $stepDescription,
                    'date' => $applicationId ? $rawDate : null,
                ];
            }
            if($application) {
                /** @var Application $application */
                $data['title'] = $application->getTitle();
            }

            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($data, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Retourne la liste des avis ou compléments liés à une demande.
     *
     * @param Request $request
     * @param string $type Type de données : 'evaluation' ou 'complement'
     * @return JsonResponse
     */
    public function getEvaluationOrComplementList(Request $request, string $type): JsonResponse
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
            $id = $request->get('id') ?? null;
            if (!$id) {
                return new JsonResponse(['message' => $this->translator->trans('param_missing.application_id_required')], Response::HTTP_UNAUTHORIZED);
            }
            
            // Construire un tableau des parametres
            $parameters = [
                'id' => $id, //id de l'application
                'type' => $type, // Specification du type de retour demandé
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'id'),
                'search' => $request->get('search', []),
            ];

            // Appeler la méthode appropriée du repository
            $data = $this->activityRepository->getEvaluationList($parameters);

            return new JsonResponse($data, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Retourne les détails de la demande.
     * @param Request $request
     * @return JsonResponse
     */
    public function getApplicationDetails(Request $request): JsonResponse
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
                return new JsonResponse(['message' => $this->translator->trans('param_missing.application_id_required')], Response::HTTP_UNAUTHORIZED);
            }

            // Appeler la méthode appropriée du repository
            $data = $this->applicationRepository->getApplicationDetails($id);

            // Ajout data des étapes de demande
            $application = $this->applicationRepository->find($id);
            if (!$application) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.request_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }
            /** @var \App\Entity\User $currentUser */
            $userProfiles = $this->userProfileRepository->getActiveProfiles($currentUser->getId());
            /** @var Application  */
            // Récupère la première cohorte liée à l'application (actuellement unique).
            $cohort = $application->getCohortDatabase() ?->getCohortDatabases() ?->first() ?->getCohort();

            $profilesData = array_map(
                fn($profile) => [
                    'id' => $profile->getId(),
                    'role' => $profile->getRole()->value,
                ],
                array_filter(
                    $userProfiles,
                    fn($profile) => $profile->getCohort() === $cohort
                )
            );

            $highestProfile = $this->userService->getHighestPriorityRole($profilesData);
        
            /** @var \App\Entity\User $currentUser */
            $countMessageNotifications = $this->userProfileMessageRepository->getUnreadMessageCountByUser($application->getId(), $currentUser->getId());
            // Vérifier si le profil courant est autorisé pour accéder à cette demande
            $canAccessApplication = $this->applicationService->canAccessApplication($application, $userProfiles);
            if (!$canAccessApplication) {
                return new JsonResponse(['message' => $this->translator->trans('application.application_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }
            // Récupération des détails des étapes (dates) pour la demande
            $stepDates = $this->applicationService->getApplicationStepDetails($application);

            $data['stepDates'] = $stepDates;
            $data['isEligible'] = $application->isEligible();
            $data['isDraft'] = $application->isDraft();
            $isOwner = false;
            $researcher = $application->getResearcher();
            if ($researcher && $researcher->getUser()->getId() === $currentUser->getId()) {
                $isOwner = true;
            }
            $data['isOwner'] = $isOwner;

            $data['transmittedDataAt'] = $application->getTransmittedDataDate();
            // Rendre état évaluation si utilisateur connecté possède le rôle operator
            $assignmentTracker = $this->trackerRepository->find(TrackerType::EVALUATION_ASSIGNMENT);
            $firstCohort = null;
            $database = $application->getCohortDatabase();
            if ($database !== null) {
                $cohortDatabase = $database->getCohortDatabases()->first();
                $firstCohort = $cohortDatabase ? $cohortDatabase->getCohort() : null;
            }
            if (in_array('ROLE_OPERATOR', $currentUser->getRoles(), true)) {
                $database = $application->getCohortDatabase();
                if ($database !== null) {
                    $operatorUserProfile = $this->userService->findUserProfile($currentUser, $firstCohort, UserRoleEnum::ROLE_OPERATOR);
                    if ($operatorUserProfile) {
                        $isEvaluated = $this->applicationService->isApplicationEvaluatedByUser($application, $operatorUserProfile, $assignmentTracker);
                        $data['isEvaluated'] = $isEvaluated;
                    }
                }
            }
            $data['status'] = $application->getApplicationStatus()?->getName();
            $data['step'] = $application->getStep() ? $application->getStep()->getId() - 1 : null;
            $dataManager = [];

            //Récuperation les données data manager qui a fait la confirmation des données transmises
            if ($application->getApplicationStatus()->getId() ===  ApplicationStatusesType::DATA_TRANSMITTED) {
                $filteredActivities = $application->getActivities()->filter(function ($activity) {
                    return $activity->getTracker()?->getId() == TrackerType::CONFIRM_DATA_TRASMITTED;
                });
                // Récupérer la dernière activité (par ordre d'insertion dans la collection) en cas de multiple rows lignes existe
                $lastActivity = $filteredActivities->last(); // Retourne null si vide

                $dataManager['firstname'] = $lastActivity ? $lastActivity->getCreatedBy()->getUser()->getFirstname() : '';
                $dataManager['lastname'] = $lastActivity ? $lastActivity->getCreatedBy()->getUser()->getLastname() : '';
            }
            $data['dataManager'] = $dataManager;

            $applicationData = [
                'id' => $application->getId(),
                'researcher' => [
                    'id' => $application->getResearcher()?->getId(),
                ],
                'eligible' => $application->isEligible(),
            ];

            $firstCohortId = $firstCohort?->getId();
            // Récuperer les user profiles qui ont une relation a cette la cohorte de l'application
            $cohortUserProfiles = array_filter($userProfiles, function ($profile) use ($firstCohortId) {
                return $profile->getCohort() && $profile->getCohort()->getId() === $firstCohortId;
            });
            // Intégration des actions
            $applicationStatus = $application->getApplicationStatus();
            $statusId = $applicationStatus->getId();
            $statusKey = $applicationStatus->getStatusKey() ??  null;
            $isDraft = $application->isDraft();
            $data['actions'] = $this->applicationRepository->calculateActionsForApplication( $applicationData, $cohortUserProfiles, $statusId, $isDraft);
            $data['statusKey'] = $statusKey;
            $data['highestProfile'] = $highestProfile;
            $data['countNotifications'] = $countMessageNotifications;
            $pendingCommentsPublications = $this->publicationRepository->findBy([
                'application' => $application,
                'status' => 'pending',
                'user' => $currentUser
                ]
            );
            $hasPendingComments = (count($pendingCommentsPublications) > 0);
            $data['hasPendingComments'] = $hasPendingComments;


            return new JsonResponse($data, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Retourne un ensemble réduit d’informations sur la demande,
     * * utilisé dans le cas où le filtre "compact" est activé.
     * @param Request $request
     * @return JsonResponse
     */
    public function getApplicationCompactDetails(Request $request): JsonResponse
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
                return new JsonResponse(['message' => 'Id de l\'application obligatoire'], Response::HTTP_UNAUTHORIZED);
            }

            $application = $this->applicationRepository->findOneBy(['id' => $id]);
            if (!$application) {
                return new JsonResponse(['status' => Response::HTTP_NOT_FOUND, 'message' => 'Aucune application trouvé avec cet identifiant'], Response::HTTP_NOT_FOUND);
            }

            $researcherUserProfile = $application->getResearcher();
            if (!$researcherUserProfile) {
                return new JsonResponse(['status' => Response::HTTP_NOT_FOUND, 'message' => 'Aucune utilisateur lié à cette demande'], Response::HTTP_NOT_FOUND);
            }
            $researcher = $researcherUserProfile->getUser();
            // Vérifier si le profil courant est autorisé pour accéder à cette demande
            /** @var \App\Entity\User $currentUser */
            $userProfiles = $this->userProfileRepository->getActiveProfiles($currentUser->getId());
            $canAccessApplication = $this->applicationService->canAccessApplication($application, $userProfiles);
            if (!$canAccessApplication) {
                return new JsonResponse(['message' => $this->translator->trans('application.application_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }
            /** @var Application $application */
            $data = [
                'title' => $application->getTitle() ?? '',
                'acronym' => $application->getAcronym() ?? '',
                'createdAt' => $application->getCreatedAt()?->format('Y-m-d H:i'),
                'owner' => $researcher->getFirstname() && $researcher->getLastname() ? $researcher->getFirstname() . ' ' . $researcher->getLastname() : '',
            ];

            return new JsonResponse($data, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Fournit les détails d'évaluation d'une application spécifique.
     *
     * Cette méthode vérifie l'authentification de l'utilisateur, récupère l'application
     * par son identifiant, puis extrait les informations d'évaluation (note, date,
     * document associé, décision favorable) si elles existent.
     *
     * @param Request $request La requête HTTP contenant l'identifiant de l'application.
     * @return JsonResponse Une réponse JSON contenant les détails de l'évaluation ou un message d'erreur.
     */
    public function provideApplicationEvaluationDetails(Request $request): JsonResponse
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
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }
            /** @var \App\Entity\User $currentUser */

            // Récupération de l'ID d'application depuis les paramètres de la requête
            $applicationId = $request->get('id');

            if (empty($applicationId)) {
                return new JsonResponse([
                    "status" => Response::HTTP_BAD_REQUEST,
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération de l'entité Application
            $application = $this->entityManager->getRepository(Application::class)->find($applicationId);
            if (!$application) {
                return new JsonResponse([
                    "status" => Response::HTTP_NOT_FOUND,
                    "message" => $this->translator->trans('application.application_not_found')
                ], Response::HTTP_NOT_FOUND);
            }

            // Initialisation de la réponse avec la date de soumission
            $evaluation = [
                'submissionDate' => $application->getSubmissionDate() ?? '',
                'note' => '',
                'evaluationDate' => '',
                'documentPath' => '',
                'documentFilename' => '',
                'givingOpinion' => '',
                'originFileName' => ''
            ];

            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            $operatorUserProfile = $this->userService->findUserProfile($currentUser, $cohort, UserRoleEnum::ROLE_OPERATOR);

            $filteredActivities = $application->getActivities()->filter(function ($activity) use ($operatorUserProfile) {
                return $activity->getTracker()?->getId() === TrackerType::EVALUATION
                    && $activity->getCreatedBy() === $operatorUserProfile;
            });

            $isEvaluated = !$filteredActivities->isEmpty(); // si le collection est vide donc c'est non évalué

            if (!$isEvaluated) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.request_not_yet_evaluate')
                ], Response::HTTP_OK);
            }

            $lastActivity = $filteredActivities->isEmpty() ? null : $filteredActivities->last();

            // Parcours les details d'activité (evaluation) liées à l'application
            foreach ($lastActivity->getActivityDetails() as $activityDetails) {
                $key = $activityDetails->getPropertyKey();
                $value = $activityDetails->getPropertyValue();

                switch ($key) {
                    case 'note':
                        $evaluation['note'] = $value;
                        $evaluation['evaluationDate'] = $activityDetails->getCreatedAt();
                        break;
                    case 'document':
                        $filename = $activityDetails->getDocument()?->getFilename();
                        $context = $activityDetails->getDocument()?->getContext();
                        $evaluation['documentPath'] = $this->documentService->getDocumentPath($context, $filename);
                        $evaluation['documentFilename'] = $filename;
                        $evaluation['originFileName'] = $activityDetails->getDocument()?->getOriginFileName();

                        break;
                    case 'is_favorable':
                        $evaluation['givingOpinion'] = $value;
                        break;
                }
            }

            return new JsonResponse($evaluation, Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'status' => 'error',
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Fournit les détails de la décision d'évaluation d'une application spécifique.
     *
     * Cette méthode vérifie l'authentification de l'utilisateur, récupère l'application
     * par son identifiant, puis extrait les informations liées à la décision (note, date,
     * document associé, avis favorable) si elles existent.
     *
     * @param Request $request La requête HTTP contenant l'identifiant de l'application.
     * @return JsonResponse Une réponse JSON contenant les détails de la décision ou un message d'erreur.
     */
    public function provideApplicationDecisionDetails(Request $request): JsonResponse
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
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupération de l'ID d'application depuis les paramètres de la requête
            $applicationId = $request->get('id');

            if (empty($applicationId)) {
                return new JsonResponse([
                    "status" => Response::HTTP_BAD_REQUEST,
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération de l'entité Application
            $application = $this->applicationRepository->find($applicationId);
            if (!$application) {
                return new JsonResponse([
                    "status" => Response::HTTP_NOT_FOUND,
                    "message" => $this->translator->trans('application.application_not_found')
                ], Response::HTTP_NOT_FOUND);
            }

            // Vérifie si l'application a déjà été évaluée (approuvée ou rejetée)
            $currentStatus = $application->getApplicationStatus();

            if ($currentStatus && !in_array($currentStatus->getId(), [ApplicationStatusesType::APPROVED, ApplicationStatusesType::REJECTED], true)) {
                return new JsonResponse([
                    'status' => Response::HTTP_OK,
                    'message' => 'Aucune décision n’a encore été prise pour cette demande.'
                ], Response::HTTP_OK);
            }

            // Initialisation de la réponse
            $decision = [
                'note' => '',
                'decisionDate' => '',
                'documentPath' => '',
                'documentFilename' => '',
                'originFileName' => '',
                // Détermine l'avis selon le statut de l'application (Favorable ou Défavorable)
                'givingOpinion' => $application->getApplicationStatus()->getId() == ApplicationStatusesType::APPROVED ? 'Favorable' : 'Défavorable'
            ];

            // Récupération du tracker de type DECISION
            $tracker = $this->trackerRepository->find(TrackerType::DECISION);

            // Parcours des activités liées à l'application
            foreach ($application->getActivities() as $activity) {
                if ($activity->getTracker() === $tracker) {

                    foreach ($activity->getActivityDetails() as $detail) {
                        $key = $detail->getPropertyKey();
                        $value = $detail->getPropertyValue();

                        switch ($key) {
                            case 'note':
                                $decision['note'] = $value;
                                $decision['decisionDate'] = $detail->getCreatedAt();
                                break;
                            case 'document':
                                $filename = $detail->getDocument()?->getFilename();
                                $context =  $detail->getDocument()?->getContext();
                                $decision['documentPath'] = $this->documentService->getDocumentPath($context, $filename);
                                $decision['documentFilename'] = $filename;
                                $decision['originFileName'] = $detail->getDocument()?->getOriginFileName();
                                break;
                        }
                    }

                    break; // Une seule activité DECISION suffit
                }
            }

            return new JsonResponse($decision, Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'status' => 'error',
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     *  Cette fonction retourne le dernier complément
     * @param Request $request
     * @return JsonResponse
     */
    public function getLastComplement(Request $request): JsonResponse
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
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupération de l'ID d'application depuis les paramètres de la requête
            $applicationId = $request->get('id');

            if (empty($applicationId)) {
                return new JsonResponse([
                    "status" => Response::HTTP_BAD_REQUEST,
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération de l'entité Application
            $application = $this->entityManager->getRepository(Application::class)->find($applicationId);
            if (!$application) {
                return new JsonResponse([
                    "status" => Response::HTTP_NOT_FOUND,
                    "message" => $this->translator->trans('application.application_not_found')
                ], Response::HTTP_NOT_FOUND);
            }

            $complements = $this->activityRepository->findBy([
                'application' => $applicationId,
                'tracker' => TrackerType::SUPPLEMENT_REQUIREMENT
            ], ['createdAt' => 'DESC']);
            $lastComplement = $complements[0] ?? null;

            if (!$lastComplement) {
                return new JsonResponse([
                    'status' => Response::HTTP_OK,
                    'message' => $this->translator->trans('application.application_pending')
                ], Response::HTTP_OK);
            }

            $date = $lastComplement->getCreatedAt()->format('d/m/Y H:i');
            $note = null;

            foreach ($lastComplement->getActivityDetails() as $detail) {
                if ($detail->getPropertyKey() === 'note') {
                    $note = $detail->getPropertyValue();
                    break;
                }
            }

            $data = [
                'id' => $lastComplement->getId(),
                'date' => $date,
                'note' => $note,
            ];

            return new JsonResponse([
                'data' => $data
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'status' => 'error',
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function exportListApplication(Request $request): StreamedResponse|JsonResponse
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
            $userProfiles = $this->entityManager->getRepository(UserProfile::class)->findBy(['user' => $currentUser]);

            // Construire un tableau des parametres
            $parameters = [
                'userProfiles' => $userProfiles,
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
                'locale' => $request->headers->get('accept-language') ?? 'fr',
                'isExport' => true,
            ];

            $applications = $this->applicationRepository->getApplicationListByRole($parameters);
            // Exporter la liste des applications récupérés dans un fichier CSV
            return $this->csvExportService->exportApplications($applications);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function exportApplicationAsPdf(Request $request): Response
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
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupération de l'ID d'application depuis les paramètres de la requête
            $applicationId = $request->get('id');
            $locale = $request->headers->get('accept-language') ?? 'fr';

            if (empty($applicationId)) {
                return new JsonResponse([
                    "status" => Response::HTTP_BAD_REQUEST,
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération de l'entité Application
            $application = $this->entityManager->getRepository(Application::class)->find($applicationId);
            if (!$application) {
                return new JsonResponse([
                    "status" => Response::HTTP_NOT_FOUND,
                    "message" => $this->translator->trans('application.application_not_found')
                ], Response::HTTP_NOT_FOUND);
            }
            // Vérifie que l'utilisateur connecté est bien le responsable de l'application
            $researcherUserProfile = $application->getResearcher();
            if (!$researcherUserProfile) {
                return new JsonResponse(['status' => Response::HTTP_NOT_FOUND, 'message' => 'Aucune utilisateur lié à cette demande'], Response::HTTP_NOT_FOUND);
            }
            $researcher = $researcherUserProfile->getUser();
            // Vérifier si le profil courant est autorisé pour accéder à cette demande
            /** @var \App\Entity\User $currentUser */
            $userProfiles = $currentUser->getUserProfiles()->toArray();
            $canAccessApplication = $this->applicationService->canAccessApplication($application, $userProfiles);
            if (!$canAccessApplication) {
                return new JsonResponse(['message' => $this->translator->trans('application.application_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            //$logoUrl = $request->getSchemeAndHttpHost() . '/assets/images/logo.png';
            $logoUrl = $request->getSchemeAndHttpHost() . $this->parameters->get('app.logo_path');

            $publications = $this->publicationRepository->findByApplicationAndType($application, 2);
            // Transformer en tableau associatif [reference => fieldValue]
            $publicationValues = [];
            $document = null;
            $documentVariablesInterestFile = null;
            foreach ($publications as $publication) {
                $publicationValues[$publication->getReference()] = $publication->getFieldValue();
                if ($publication->getFieldValue() == "document_variables_interest_file") {
                    $document = $this->entityManager->getRepository(Document::class)->findOneBy(["publication" =>  $publication]);
                }
            }
            // Récupération des catégories de données liés à l'application
            $dataCategories = $application->getDataCategories();
            $publicationValues['variables_interest_input'] = $dataCategories
                ? array_map(fn($category) => $category->getName(), $dataCategories->toArray())
                : [];
            $documentVariableInterestFileName = null;
            if ($document) {
                $documentVariablesInterestFile = $request->getSchemeAndHttpHost() . "/". $this->parameters->get('app.publication_path'). $document->getFilename();
                $documentVariableInterestFileName = $document->getOriginFileName();
            }
            $reference = $application->getReference();
            $fileName = strtolower(preg_replace('/[^A-Za-z0-9_\-]/', '_', $reference)) . '.pdf';

            $pdfContent = $this->pdfGeneratorService->generateApplicationPdf(
                $application,
                $logoUrl,
                $locale,
                $documentVariablesInterestFile, 
                $documentVariableInterestFileName,
                $publicationValues,
            );

            $data = [
                'pdf' => base64_encode($pdfContent),
                'title' => $fileName
            ];

           return new JsonResponse([
                'data' => $data
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'status' => 'error',
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Liste des messages d'une demande.
     */
    public function provideApplicationMessages(Request $request): JsonResponse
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

            // Récupération de l'ID d'application depuis les paramètres de la requête
            $applicationId = $request->get('id');

            if (empty($applicationId)) {
                return new JsonResponse([
                    "status" => Response::HTTP_BAD_REQUEST,
                    "message" => $this->translator->trans('param_missing.application_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Paramètres de tri valides
            $since = $request->get('since');

            // Initialiser $sinceDateTime à null par défaut
            $sinceDateTime = null;

            if ($since) {
                try {
                    $sinceDateTime = new \DateTimeImmutable($since);
                } catch (\Exception $e) {
                    return new JsonResponse([
                        'status' => Response::HTTP_BAD_REQUEST,
                        'message' => $this->translator->trans('param_invalid.since')
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            //Appel au repository pour récupérer les messages
            $messages = $this->messageRepository->getMessageList($applicationId, $sinceDateTime);

            // Retourner les informations des messages sous forme de réponse JSON
            return new JsonResponse($messages, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
