<?php

namespace App\State\Provider;

use App\Enum\UserRoleEnum;
use Doctrine\DBAL\Exception;
use App\Service\UserService;
use App\Entity\CohortDatabase;
use App\Service\GlobalService;
use App\Service\DocumentService;
use ApiPlatform\Metadata\Operation;
use App\Service\ApplicationService;
use App\Repository\CohortRepository;
use App\Repository\MessageRepository;
use App\Repository\DocumentRepository;
use Doctrine\ORM\PersistentCollection;
use App\DBAL\Types\DocumentContextType;
use ApiPlatform\State\ProviderInterface;
use App\Repository\ApplicationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use App\Repository\ActivityDetailsRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class DocumentProvider implements ProviderInterface
{

    public function __construct(
        private readonly RequestStack          $requestStack,
        private readonly Security              $security,
        private readonly GlobalService         $globalService,
        private readonly DocumentService       $documentService,
        private readonly DocumentRepository    $documentRepository,
        private readonly ApplicationRepository $applicationRepository,
        private ActivityDetailsRepository    $activityDetailsRepository,
        private readonly CohortRepository      $cohortRepository,
        private readonly TranslatorInterface   $translator,
        private ApplicationService             $applicationService,
        private readonly UserService               $userService,
        private MessageRepository $messageRepository,
        private readonly ParameterBagInterface $parameters
    )
    {
    }

    /**
     * Cette méthode sera appelée par API Platform
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {

       
        $result = [];
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();

        // Traitement pour chaque opération
        switch ($operationName) {

            case 'list-documents':
                $result = $this->provideDocuments($request);
                break;

            case 'document-download-all':
                $result = $this->documentDownloadAll($request);
                break;
            
            case 'view-document':
                $result = $this->viewDocument($request);
                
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
     * Cette fonction Retourne une liste de documents liés à une cohorte ou à une demande, en fonction des filtres fournis dans la requête.
     * @param Request $request
     * @return JsonResponse
     */
    public function provideDocuments(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            /** @var \App\Entity\User $currentUser */

            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }
            // Construire un tableau des parametres
            /** @var \App\Entity\User $currentUser */
            $parameters = [
                'currentUser' => $currentUser,
                'allCohorts' => false,
                'applicationId' => $request->get('applicationId'),
                'cohortId' => $request->get('cohortId'),
                'documentSpaceType' => $request->get('documentSpaceType'),
                'direction' => $request->get('direction', 'DESC'),
                'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                'orderBy' => $request->get('orderBy', 'createdAt'),
                'search' => $request->get('search', []),
            ];
            $application = $cohort = null;

            if ($parameters['applicationId']) {
                $application = $this->applicationRepository->find($parameters['applicationId']);
                if (!$application) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('application.application_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
                $database = $application->getCohortDatabase();
                $cohortDatabases = $database->getCohortDatabases();
                if ($cohortDatabases instanceof PersistentCollection && !$cohortDatabases->isEmpty()) {
                    $firstItem = $database->getCohortDatabases()->first();
                    if ($firstItem instanceof CohortDatabase) {
                        $cohort = $firstItem->getCohort();
                    }
                }
            }
            if ($parameters['cohortId']) {
                $cohort = $this->cohortRepository->find($parameters['cohortId']);
            }


            if (null === $cohort) {
                $parameters['allCohorts'] = true;
            }
            $parameters['cohort'] = $cohort;
            $parameters['cohortId'] =  $cohort->getId();

            if ($cohort) {
                // Vérifier si utlisateur courant possède un profil admin actif sur cette cohorte
                $adminUserProfile = $this->userService->findUserProfile($currentUser, $cohort, UserRoleEnum::ROLE_ADMIN, false);
                $parameters['isAdmin'] = $adminUserProfile ? true : false;

                // Vérifier si utlisateur courant possède un profil superAdmin actif sur cette cohorte
                $superAdminUserProfile = $this->userService->findUserProfile($currentUser, $cohort, UserRoleEnum::ROLE_SUPERADMIN, false);
                $parameters['isSuperAdmin'] = $superAdminUserProfile ? true : false;

            }
            $documents = $this->documentRepository->getDocuments($parameters);
               // Ajout Nom de de la cohorte et de la demande si la liste est par demande
            if ($application) {
                $documents['applicationName'] = $application->getTitle();
                $researcherId = $application->getResearcher()->getUser();
                $isOwner = $researcherId->getId() === $currentUser->getId();
                $documents['isOwner'] = $isOwner;

                $database = $application->getCohortDatabase()?->getCohortDatabases()?->first()?->getCohort();
               
            }

            if ($cohort) {
                $documents['cohortName'] = $cohort->getName();
                $documents['cohortId'] = $cohort->getId();
                $documents['isAdmin'] = $parameters['isAdmin'] ? true : false;
            }
         
           if (!empty($documents['data'])) {
                foreach ($documents['data'] as &$doc) {
                    $isMine = false;

                    switch ($doc['context']) {
                        case 'message':
                            if (isset($doc['messageId'])) {
                                $message = $this->messageRepository->find($doc['messageId']);
                                if ($message && $message->getSender()->getId() === $currentUser->getId()) {
                                    $isMine = true;
                                }
                            }
                            break;

                        case 'publication':
                            $isMine = false;
                            break;

                        case 'application_document_space':
                            $activities = $this->activityDetailsRepository->findOneBy(['document' => $doc['id']]);
                            if ($activities) {
                                $userCreatedBy = $activities->getActivity()?->getCreatedBy()?->getUser();
                                    if ($userCreatedBy && $currentUser->getId() === $userCreatedBy->getId()) {
                                        $isMine = true;
                                    }
                            }
                            break;

                        default:
                            $isMine = false;
                    }

                    $doc['isMine'] = $isMine;
                }
            }

            

            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($documents, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Cette fonction Retourne un fichier zip contient les documents liés à une cohorte ou à une demande, en fonction des filtres fournis dans la requête.
     * @param Request $request
     * @return BinaryFileResponse|JsonResponse
     */
    public function documentDownloadAll(Request $request): BinaryFileResponse|JsonResponse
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
                'allCohorts' => false,
                'applicationId' => $request->get('applicationId'),
                'cohortId' => $request->get('cohortId'),
                'documentSpaceType' => $request->get('documentSpaceType'),
                'search' => $request->get('search', []),
            ];
            $cohort = null;
            if ($parameters['applicationId']) {
                $application = $this->applicationRepository->find($parameters['applicationId']);
                if (!$application) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('application.application_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
                $database = $application->getCohortDatabase();
                // Récupération de la cohorte à partir de la base de donnée lié à la demande
                $cohortDatabases = $database->getCohortDatabases();
                if ($cohortDatabases instanceof PersistentCollection && !$cohortDatabases->isEmpty()) {                    $firstItem = $database->getCohortDatabases()->first();
                    if ($firstItem instanceof CohortDatabase) {
                        $cohort = $firstItem->getCohort();
                    }
                }
            }
            if ($parameters['cohortId']) {
                $cohort = $this->cohortRepository->find($parameters['cohortId']);
            }

            if ($cohort == null) {
                $parameters['allCohorts'] = true;
            }

            $parameters['cohort'] = $cohort;

            $documents = $this->documentRepository->getDocuments($parameters,true);

            // Créer un fichier ZIP temporaire
            if (empty($documents)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.no_documents'),
                ], Response::HTTP_BAD_REQUEST);
            }
            $dir = $this->parameters->get('kernel.project_dir') . '/var/uploads/tmp';

            // Crée le dossier s’il n'existe pas
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            $fileName = '/documents_' . uniqid() . '.zip';
            $zipPath = $dir . $fileName;

            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
                return new JsonResponse([
                    'message' => 'Impossible de créer le fichier ZIP !',
                ], Response::HTTP_BAD_REQUEST);
            }
            $usedNames = [];

            // Ajouter les fichiers
            foreach ($documents as $document) {
                $filePath = $this->parameters->get('app.file_path') . $document['filePath'];
                $originalName = $document['originFileName'] ?? basename($filePath);
             
                 if (!file_exists($filePath)) {
                    continue;
                }

                $zipName = $originalName;
                $i = 1;
                // Garantit des noms uniques dans le ZIP afin d’éviter l’écrasement
                // lorsque plusieurs documents ont le même nom original
                 while (isset($usedNames[$zipName])) {
                    $zipName = sprintf(
                        '%s_%d.%s',
                        pathinfo($originalName, PATHINFO_FILENAME),
                        $i++,
                        pathinfo($originalName, PATHINFO_EXTENSION)
                    );
                }

                $usedNames[$zipName] = true;
                $zip->addFile($filePath, $zipName);
            }
            if ($zip->numFiles == 0) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.no_documents'),
                ], Response::HTTP_BAD_REQUEST);
            }
            $zip->close();
            // Réponse : téléchargement de l'archive
            $response = new BinaryFileResponse($zipPath);
            $response->setContentDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                'documents.zip'
            );
            // Supprimer le fichier après envoi
            $response->deleteFileAfterSend(true);
            return $response;
        } catch (\Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Cette fonction permet de visualiser un document lié à une cohorte ou à une demande,
     *
     * @param Request $request La requête HTTP contenant les paramètres nécessaires.
     * @return JsonResponse Retourne le fichier à visualiser ou une réponse JSON en cas d'erreur.
     */
    private function viewDocument(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            /** @var \App\Entity\User $currentUser */
            $userProfiles = $currentUser->getUserProfiles()->toArray();
            $id = $request->get('id');
           
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            $doc = $this->documentRepository->find($id);
            if (!$doc) {
                throw new NotFoundHttpException($this->translator->trans('global.document_not_found'));
            }

            $filePath = $this->documentService->getDocumentPath($doc->getContext(), $doc->getFilename());
           
            $context = $doc->getContext() === 'cohort_document_space' ? DocumentContextType::COHORT_DOCUMENT_SPACE : $doc->getContext();
            $canAccess= false;

            if ($context === DocumentContextType::COHORT_DOCUMENT_SPACE) {
                    $cohort = $doc->getCohort();

                    foreach ($cohort->getUserProfiles() as $userProfile) {
                        $userProfileRole = $userProfile->getRole();
                        if (in_array($userProfileRole, [UserRoleEnum::ROLE_ADMIN, UserRoleEnum::ROLE_OPERATOR, UserRoleEnum::ROLE_RESEARCHER], true)
                             && ($userProfile->getUser()?->getId()!= $currentUser->getId()) && (!$userProfile->isArchived())) {
                               $canAccess = true;
                            }
                        }
                } else {
                    $activities = $this->activityDetailsRepository->findBy(['document' => $id]);
                    $application = null;
                    if($activities){
                        foreach ($activities as $activitie) {
                            $activity[] = $activitie->getActivity();
                            $application = $activitie->getActivity()->getApplication();
                        }
                    } elseif($doc->getPublication()) {
                        $application = $doc->getPublication()->getApplication();
                    } elseif($doc->getMessage()){
                        $application = $doc->getMessage()->getApplication();
                    }

                    $canAccess = $this->applicationService->canAccessApplication($application, $userProfiles);

                }
                if (!$canAccess) {
                 return new JsonResponse(
                 ['message' => $this->translator->trans('application.application_unauthorized')], 
                 Response::HTTP_UNAUTHORIZED);
                }

            return new JsonResponse(
                ['filePath' => $filePath], 
                 Response::HTTP_OK);
            } catch (\Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

}
