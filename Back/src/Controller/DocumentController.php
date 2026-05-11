<?php

namespace App\Controller;

use App\Enum\UserRoleEnum;
use App\Service\GlobalService;
use App\Service\DocumentService;
use App\Service\ApplicationService;
use App\Repository\DocumentRepository;
use App\DBAL\Types\DocumentContextType;
use App\Service\DocumentConverterService;
use Symfony\Bundle\SecurityBundle\Security;
use App\Repository\ActivityDetailsRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class DocumentController extends AbstractController
{
    public function __construct(
        private readonly Security  $security,
        private DocumentRepository $documentRepository,
        private readonly GlobalService $globalService,
        private ActivityDetailsRepository    $activityDetailsRepository,
        private ApplicationService $applicationService,
        private readonly TranslatorInterface $translator,
        private DocumentService $documentService,
        private DocumentConverterService $documentConverterService
    ) {}

    #[Route('/api/documents/{context}/{path<.+>}', name: 'api_document', methods: ['GET'])]
    public function serveDocument(string $context,string $path,Request $request): BinaryFileResponse|JsonResponse
    {
        try{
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
            /** @var \App\Entity\User $currentUser */
            $userProfiles = $currentUser->getUserProfiles()->toArray();

            $canAccess= false;
            $mode = $request->query->get('mode', 'download');
            
            $document = $this->documentRepository->getDocumentByName($path);
            if (!$document) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('global.document_not_found')
                    ], Response::HTTP_NOT_FOUND);
            }

            if ($context === DocumentContextType::COHORT_DOCUMENT_SPACE) {
                $cohort = $document->getCohort();

                foreach ($cohort->getUserProfiles() as $userProfile) {
                    if (in_array($userProfile->getRole(), [UserRoleEnum::ROLE_ADMIN,UserRoleEnum::ROLE_OPERATOR,UserRoleEnum::ROLE_RESEARCHER,UserRoleEnum::ROLE_SUPERADMIN], true)
                    && ($userProfile->getUser()?->getId()=== $currentUser->getId()) && (!$userProfile->isArchived())) {
                        $canAccess = true;
                    }
                }
            } elseif($context === DocumentContextType::COHORT){
                $canAccess = true;
            } else {
                $activities = $this->activityDetailsRepository->findBy(['document' => $document->getId()]);
                $application = null;
                if($activities){
                    foreach ($activities as $activitie) {
                        $activity[] = $activitie->getActivity();
                        $application = $activitie->getActivity()->getApplication();
                    }
                } elseif($document->getPublication()) {
                    $application = $document->getPublication()->getApplication();
                } elseif($document->getMessage()){
                    $application = $document->getMessage()->getApplication();
                }

                $canAccess = $this->applicationService->canAccessApplication($application, $userProfiles);

            }
            if (!$canAccess) {
            return new JsonResponse(
            ['message' => $this->translator->trans('application.application_unauthorized')],
            Response::HTTP_UNAUTHORIZED);
            }

        
            $baseDir = $this->getParameter('app.document_dir');
            $filePath = $this->documentService->getAbsolutePath($context, $document->getFilename());

            if (!$filePath || !file_exists($filePath)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.no_documents'),
                ], Response::HTTP_BAD_REQUEST);
            }
            $disposition = $mode === 'view'? ResponseHeaderBag::DISPOSITION_INLINE: ResponseHeaderBag::DISPOSITION_ATTACHMENT;
            $extension = strtolower(pathinfo($document->getFilename(), PATHINFO_EXTENSION));

            $viewableExtensions = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'];

            $mustConvertToPdf = !in_array($extension, $viewableExtensions, true);

            if ($mode === 'view' && $mustConvertToPdf) {
                $disposition = ResponseHeaderBag::DISPOSITION_INLINE;
                $filePath = $this->documentConverterService->convertToPdf($filePath,$baseDir);
            }

            return $this->file(
                $filePath,
                $document->getOriginFileName(),
                $disposition
            );
        } catch (\Exception $e) {
            return new JsonResponse(
              [
               'message' => $e->getMessage()
              ],
              Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}