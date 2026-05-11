<?php

namespace App\State\Processor;

use App\Entity\Cohort;
use App\Entity\TypeDocument;
use App\Service\GlobalService;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\TypeDocumentRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;


final class TypeDocumentProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly GlobalService $globalService,
        private readonly TypeDocumentRepository $typeDocumentRepository,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private TranslatorInterface $translator
        
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'upsert-type':
                return $this->editType($request, $requestData ?? []);
            case 'delete-type':
                return $this->deleteTypeDocument($request);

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
    }

       
    /**
     * Traite ajout ou modification de type document.
     * @param Request $request 
     * @param array $requestData 
     * @return JsonResponse
     */
    public function editType(Request $request, array $requestData): JsonResponse
    {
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

        // Récupère ou crée un type document
        $id = $request->query->get('id') ?? null;

        if ($id) {
            $type = $this->entityManager->getRepository(TypeDocument::class)->find($id);
            if (!$type) {
                return new JsonResponse([
                    'message' => $this->translator->trans('type_document.not_found'),
                ], Response::HTTP_NOT_FOUND);
            }
        } else {
            $type = new TypeDocument();
        }

        // Mise à jour des champs de base
        $type->setLabel($requestData['label'] ?? $type->getLabel());
        $type->setDescription($requestData['description'] ?? $type->getDescription());


        if (isset($requestData['cohortId'])) {
            $cohort = $this->entityManager->getRepository(Cohort::class)->find($requestData['cohortId']);
            if (!$cohort) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.cohort_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

            $type->setCohort($cohort);
        }

        // Enregistrement
        $this->entityManager->persist($type);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => $id ? $this->translator->trans('type_document.upsert_type.type_document_updated'): $this->translator->trans('type_document.upsert_type.type_document_created'),
        ], Response::HTTP_OK);
    }

    /**
     * Supprime un type document s’il n’est lié à aucun cohort ni document.
     */
    public function deleteTypeDocument(Request $request): JsonResponse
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
            // Récupérer ID type document
            $typeId = $request->get('id');

            if ($typeId === null) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('type_document.id_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Vérifier l'existence du TypeDocument
            $type = $this->entityManager->getRepository(TypeDocument::class)->find($typeId);
            if (!$type) {
                return new JsonResponse(
                    ["message" => $this->translator->trans('type_document.id_required')],
                    Response::HTTP_NOT_FOUND
                );
            }

             //  Vérification de l'attribution d'un type de document à un document avant son archivage
            $hasRelatedDocuments = $this->typeDocumentRepository->hasRelatedDocuments($type->getId());
            if($hasRelatedDocuments) {
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('type_document.block_archive_type_document')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $type->setIsArchived(true);
            $this->entityManager->flush();

            return new JsonResponse(
                ["message" => $this->translator->trans('type_document.archive_type_document')],
                Response::HTTP_OK
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ["message" => $this->translator->trans('global.error_occurred') . $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
