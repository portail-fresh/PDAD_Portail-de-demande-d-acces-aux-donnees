<?php

namespace App\State\Processor;

use App\Entity\Message;
use App\Entity\Application;
use App\Entity\UserProfile;
use App\Service\GlobalService;
use App\Service\DocumentService;
use ApiPlatform\Metadata\Operation;
use App\Service\ApplicationService;
use App\Service\NotificationService;
use App\DBAL\Types\DocumentContextType;
use App\Service\EntityValidatorService;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\TypeDocumentRepository;
use App\Repository\UserProfileRepository;
use App\Service\NotificationMessageService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\UserProfileMessageRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MessageProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly EntityManagerInterface  $em,
        private readonly GlobalService           $globalService,
        private readonly Security                $security,
        private readonly DocumentService         $documentService,
        private readonly NotificationService     $notificationService,
        private readonly NotificationMessageService     $notificationMessageService,
        private readonly UserProfileMessageRepository     $userProfileMessageRepository,
        private readonly EntityValidatorService     $entityValidatorService,
        private readonly UserProfileRepository   $userProfileRepository,
        private readonly TypeDocumentRepository   $typeDocumentRepository,
        private readonly ApplicationService        $applicationService,
        private readonly TranslatorInterface     $translator
    ) {}


    /**
     * @inheritDoc
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);
        $operationName = $operation->getName();
        $result = null;

        // Traitement pour chaque opération
        switch ($operationName) {
            case 'message-add':
                $result = $this->messageAdd($request);
                break;
            case 'resolve-message-notifications':
                $result = $this->resolveMessageNotifications($request);
                break;
            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "status" => Response::HTTP_NOT_FOUND,
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }
        return $result;
    }
    /**
     * Ajouter un message par application
     */
    public function messageAdd(Request $request): JsonResponse
    {
        try {
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Récupère l'utilisateur connecté
            $user = $this->security->getUser();
            if (!$user) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            $applicationId = $request->attributes->get('id') ?? null;
            $profileId = $request->get('profileId') ? intval($request->get('profileId')) :  null;

            $content = $request->request->get('content');
            if (!$content ) {
                return new JsonResponse([
                    'message' => $this->translator->trans('param_missing.message')
                ], Response::HTTP_BAD_REQUEST);
            }
            if (!$applicationId || !$profileId) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.required_data_missing')
                ], Response::HTTP_BAD_REQUEST);
            }
       
            $senderProfile = $this->entityValidatorService->validateEntity(UserProfile::class, $profileId);
            $application = $this->entityValidatorService->validateEntity(Application::class, $applicationId);
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            if (!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }

            $message = new Message();
            /** @var \App\Entity\User $user */
            $message->setSender($user);
            $message->setSenderProfile($senderProfile);
            $message->setApplication($application);
            $message->setContent($content);
            $this->em->persist($message);

            // Récupération des destinataires 
            $receiversProfiles = $this->collectReceivers($application, $senderProfile);

            // Création des notifications 
            $this->notificationMessageService->createNotificationForMessage($receiversProfiles, $message, $application);

            // Traiter les fichiers (s'il y en a)
           $files = $request->files->all() ?? [];
           $this->attachDocuments($message, $files, $cohort->getId());

            $this->em->flush();
        
            // Envoi notification au chercheur de la demande
            $researcherApplication = $application->getResearcher()->getUser();
        
            // Envoi d'email aux admin et operator
            /** @var \App\Entity\User $user */
            $title = $application->getTitle();
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            $cohortName = $cohort->getName();
            $userProfileCondition = $researcherApplication->getId() != $user->getId() ? 1 : 0;

            foreach($receiversProfiles as $userProfile) {
                $profileUser = $userProfile->getUser();
                if($profileUser->getId() != $user->getId()) {
                    $dataMessage = [
                        '$firstname' => $profileUser->getFirstName(),
                        '$lastname' => $profileUser->getLastname(),
                        '$applicationTitle' => $title,
                        '$message' => $content,
                        '$cohortName' => $cohortName,
                    ];
                    $this->notificationService->sendNotificationEmail($profileUser->getEmail(), 23, $dataMessage, null, $userProfileCondition);
                }
            }

            return new JsonResponse([
                'message' => $this->translator->trans('message.message_add'),
                'data' => [
                    'id' => $message->getId(),
                    'sender_id' => $user->getId(),
                    'profile_id' => $profileId,
                    'application_id' => $applicationId,
                    'content' => $content,
                ]
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Ajoute les pièces jointes au message.
     */
    private function attachDocuments(Message $message, array $files, ?int $cohortId): void {
    // Récupération du type document interne de la cohorte
    $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohortId);
     foreach ($files as $key => $file) {
            if ($file instanceof UploadedFile && $file->isValid() && str_starts_with($key, 'document_')) {
                $document = $this->documentService->addDocument($file, DocumentContextType::MESSAGE, $internalTypeDocument);
                $message->addDocument($document);
            }
        }
    }

    /**
     * Regroupement des profils pour les notifier
     */
    public function collectReceivers(Application $application, UserProfile $senderProfile): array
    {
        $receivers = [];
        // Si l’expéditeur n’est pas chercheur → ajouter le chercheur
        if ($senderProfile->getRole()->name !== 'ROLE_RESEARCHER') {
            if ($researcher = $application->getResearcher()) {
                $receivers[] = $researcher;
            }
        }
        // Cohorte liée
        $cohort = $application->getCohortDatabase()?->getCohortDatabases()?->first()?->getCohort();
         if (!$cohort) {
            throw new \LogicException($this->translator->trans('global.cohort_not_found'));
        }
        $admins = $this->userProfileRepository->getCohortAdministrators($cohort->getId());
        $operators = $this->userProfileRepository->getOperatorsForApplication($application->getId());
        $receivers = array_merge($receivers, $admins, $operators);

        return array_values(array_filter(
            array_unique($receivers, SORT_REGULAR),
            fn(UserProfile $receiver) => $receiver->getId() !== $senderProfile->getId()
        ));
    }

    
    /**
     * Cette fonction permet de marquer comme résolues toutes les notifications liées à un message ou une notification spécifique selon l’identifiant du profil.
     * @param Request $request
     * @return JsonResponse
     */
    public function resolveMessageNotifications(Request $request): JsonResponse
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
            $profileId = $request->get('profileId') ?? null;
            if (!$profileId) {
                return new JsonResponse(['message' => $this->translator->trans('param_missing.id')], Response::HTTP_BAD_REQUEST);
            }
            $applicationId = $request->get('applicationId') ?? null;
            if (!$applicationId) {
                return new JsonResponse(['message' => $this->translator->trans('param_missing.id')], Response::HTTP_BAD_REQUEST);
            }

            $profile = $this->entityValidatorService->validateEntity(UserProfile::class, $profileId);
            $user = $profile->getUser() ?? null;
            if (!$user) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_found')], Response::HTTP_BAD_REQUEST);
            }
            $this->entityValidatorService->validateEntity(Application::class, $applicationId);

            // Récupération de toutes les notifications lié au messsage 
            $messageNotifications = $this->userProfileMessageRepository->getMessageNotificationProfiles($user->getId(), $applicationId);
            // Marquer les notifications des profils utilisateur comme lu
            foreach($messageNotifications as $messageNotification) {
                $messageNotification->setSeen(true);
            }

            $this->em->flush();
            return new JsonResponse(
                [
                    "message" => $this->translator->trans('application.message.notification.resolve_notification')
                ],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

}
    
