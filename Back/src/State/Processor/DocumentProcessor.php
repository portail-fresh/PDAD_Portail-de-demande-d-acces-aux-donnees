<?php

namespace App\State\Processor;


use App\Entity\Cohort;
use App\Entity\Tracker;
use App\Entity\Activity;
use App\Enum\UserRoleEnum;
use App\Entity\Application;
use App\Entity\TypeDocument;
use App\Service\UserService;
use App\Service\GlobalService;
use App\DBAL\Types\TrackerType;
use App\Entity\ActivityDetails;
use App\Service\DocumentService;
use ApiPlatform\Metadata\Operation;
use App\Service\ApplicationService;
use App\Service\NotificationService;
use App\DBAL\Types\DocumentContextType;
use App\Repository\DocumentRepository ;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\ApplicationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;


final class DocumentProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly GlobalService           $globalService,
        private readonly ApplicationRepository   $applicationRepository,
        private readonly EntityManagerInterface  $em,
        private readonly DocumentService         $documentService,
        private readonly DocumentRepository      $documentRepository,
        private readonly UserService             $userService,
        private readonly NotificationService     $notificationService,
        private readonly ApplicationService        $applicationService,
        private TranslatorInterface $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {

        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $operationName = $operation->getName();
        $result = null;

        // Traitement pour chaque opération
        switch ($operationName) {

            case 'upload-document':
                $result = $this->uploadDocument($request);
                break;
            case 'delete-document':
                $result = $this->deleteDocument($request);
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
     * Cette action permet d`ajouter un document
     *
     * @param Request $request La requête contenant type, une pièce jointe.
     * @return JsonResponse
     */
    public function uploadDocument(Request $request): JsonResponse
    {
        try {
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $user = $this->security->getUser();
            if (!$user) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.user_not_found')],
                    Response::HTTP_UNAUTHORIZED);
            }

            // Récupération de l'ID d'application 'à partir des paramètres de la requête
            $id = $request->get('id');
            $typeId = $request->get('type');
            $typeUpload = $request->get('type_upload');
            $description = $request->get('description') ?? null;

            // Vérifier si le champs type est manquant ou vide
            if (empty($typeId)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('document.upload_document.document_type_required')
                ], Response::HTTP_BAD_REQUEST);
            }
            // Vérifier si le champs type upload est manquant ou vide
            if (empty($typeUpload)) {
                // Retourner une réponse d'erreur avec un statut 400 Bad Request
                return new JsonResponse([
                    "message" => $this->translator->trans('document.upload_document.upload_type_required')
                ], Response::HTTP_BAD_REQUEST);
            }


            $uploadedFile = $request->files->get('document');
            if ($uploadedFile) {
                $type = $this->em->getRepository(TypeDocument::class)->find($typeId);

                // Si type document n'existe pas, retourner un message d'avertissement.
                if (!$type) {
                    return new JsonResponse(
                        [
                            "message" => $this->translator->trans('document.upload_document.document_type_not_found'),
                            Response::HTTP_NOT_FOUND
                        ]
                    );
                }



                $context = $typeUpload === 'upload_to_application' ? DocumentContextType::APPLICATION_DOCUMENT_SPACE : DocumentContextType::COHORT_DOCUMENT_SPACE;
                $document = $this->documentService->addDocument($uploadedFile, $context, $type);
                // Ajout un document à un cohorte
                if ($context === DocumentContextType::COHORT_DOCUMENT_SPACE) {
                    if (!$id) {
                        return new JsonResponse([
                            'message' => $this->translator->trans('document.upload_document.cohort_or_application_id_missing')
                        ], Response::HTTP_BAD_REQUEST);
                    }
                    $cohort = $this->em->getRepository(Cohort::class)->find($id);
                    $cohort->addDocument($document);
                } else {
                    $application = $this->applicationRepository->find($id);
                    if (!$application) {
                        return new JsonResponse([
                            'status' => 'error',
                            'message' => $this->translator->trans('global.request_not_found'),
                        ], Response::HTTP_NOT_FOUND);
                    }
                    $tracker = $this->em->getRepository(Tracker::class)->find(TrackerType::UPLOAD_DOCUMENT);
                    $activity = new Activity();
                    /** @var \App\Entity\User $user */
                    $userProfile = $this->userService->searchUserProfile($user, $application->getCohortDatabase(), UserRoleEnum::ROLE_RESEARCHER->value);
                    $activity->setCreatedBy($userProfile);
                    $activity->setTracker($tracker);
                    $application = $this->em->getRepository(Application::class)->find($id);
                    //  Création Activity
                    $activity->setApplication($application);
                    // Création activity details pour le document
                    $activityDetailsDocument = new ActivityDetails();
                    $activityDetailsDocument->setPropertyKey('document');
                    $activityDetailsDocument->setDocument($document);
                    $activity->addActivityDetail($activityDetailsDocument);
                    $this->em->persist($activity);

                    $researcher = $application->getResearcher()->getUser();

                    $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
                    $cohortName = $cohort->getName();

                    // Envoi d'email aux utilisateurs concernés (chercheur si c'est pas lui qui met le document, operators assignés et admin de la cohorte)
                    /** @var \App\Entity\User $user */
                    $researcherReceiver = $researcher->getId() != $user->getId() ? $application->getResearcher() : null;
                    $receivers = $this->userService->collectReceiverProfiles($application, $researcherReceiver);

                    foreach ($receivers as $receiverProfile) {
                        $receiveUser = $receiverProfile->getUser();
                        if($user->getId() != $receiveUser->getId()) {
                            $dataMessage = [
                                '$firstname' => $receiveUser->getFirstName(),
                                '$lastname' => $receiveUser->getLastname(),
                                '$applicationTitle' => $application->getTitle(),
                                '$cohortName' => $cohortName,
                            ];
                            $this->notificationService->sendNotificationEmail($receiveUser->getEmail(), 25, $dataMessage, null);
                        }
                    }
                }

            }
            if ($description) {
                $document->setDescription($description);
            }
          

            $this->em->flush();
            // Retourner un message de succès.
            return new JsonResponse(
                ["message" => $this->translator->trans('document.upload_document.document_uploaded')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Cette action permet de supprimer un document
     */
    public function deleteDocument(Request $request): JsonResponse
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
                return new JsonResponse([
                    'message' => $this->translator->trans('global.user_unauthorized')
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Récupérer l'ID du document depuis l'URL
            $documentId = $request->get('idDocument');
            if (!$documentId) {
                return new JsonResponse([
                    'message' => $this->translator->trans('document.missing_document_id')
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupérer l'entité Document
            $document = $this->documentRepository->find($documentId);
            if (!$document) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.document_not_found')
                ], Response::HTTP_NOT_FOUND);
            }

            // Supprimer le document (le fichier sera aussi supprimé par VichUploader)
            $this->em->remove($document);
            $this->em->flush();

            return new JsonResponse([
                'message' => $this->translator->trans('document.delete_document')
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


}
