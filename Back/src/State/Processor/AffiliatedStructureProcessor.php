<?php

namespace App\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\AffiliatedStructure;
use App\Repository\AffiliatedStructureRepository;
use App\Service\GlobalService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;


final class AffiliatedStructureProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly RequestStack                   $requestStack,
        private readonly Security                       $security,
        private readonly GlobalService                  $globalService,
        private readonly ValidatorInterface             $validator,
        private readonly EntityManagerInterface         $entityManager,
        private readonly AffiliatedStructureRepository  $affiliatedStructureRepository,
        private readonly TranslatorInterface            $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'upsert-affiliated-structure':
                return $this->editAffiliatedStructure($request, $requestData ?? []);
            case 'archive-structure':
                return $this->archiveStructure($request);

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

    /**
     * Traite l'enregistrement ou l'édition de structures de rattachement.
     */

    public function editAffiliatedStructure($request, array $requestData): JsonResponse
    {
        // Vérifie le token d'authentification
        $authResponse = $this->globalService->verifyToken();
        if ($authResponse !== null) {
            return $authResponse;
        }

        // Récupère l'utilisateur connecté
        $currentUser = $this->security->getUser();
        if (!$currentUser) {
            return new JsonResponse(
                ['message' => $this->translator->trans('global.user_unauthorized')],
                Response::HTTP_UNAUTHORIZED
            );
        }

        // Récupère ou crée theme
        $id = $request->query->get('id') ?? null;

        if ($id) {
            $affiliatedStructure = $this->affiliatedStructureRepository->find($id);

            if (!$affiliatedStructure) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.structure_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

        } else {
            $affiliatedStructure = new AffiliatedStructure();
            $this->entityManager->persist($affiliatedStructure);
        }
        // Vérification du nom de la structure : autre n est pas permis
        $designation = strtolower(trim($requestData['designation'] ?? ''));

        if (in_array($designation, ['autre', 'autres', 'other', 'others'])) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.structure_invalid_designation'),
            ], Response::HTTP_BAD_REQUEST);
        }
        // Mise à jour des champs de base
        $affiliatedStructure->setDesignation($requestData['designation'] ?? $affiliatedStructure->getDesignation());
        $affiliatedStructure->setDescription($requestData['description'] ?? $affiliatedStructure->getDescription());

        // Enregistrement
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => $id ? $this->translator->trans('affiliated_structure.upsert_affiliated_structure.structure_updated') : $this->translator->trans('affiliated_structure.upsert_affiliated_structure.structure_created'),
        ], Response::HTTP_OK);
    }

    /**
     * Archivage structure de rattachement si pas de users attachés à cette dernière
     */
    public function archiveStructure(Request $request): JsonResponse
    {
        try {
            // Récupération identifiant structure de rattachement à partir des paramètres de la requête
            $id = $request->get('id');

            if ($id === null) {
                // Vérification si ID est fourni
                return new JsonResponse(
                    ['message' => $this->translator->trans('param_missing.structure_id')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de la structure de rattachement à partir de son ID
            $affiliatedStructure = $this->affiliatedStructureRepository->find($id);

            if ($affiliatedStructure === null) {
                // La structure de rattachement n`existe pas dans la base de données
                return new JsonResponse(
                    ['message' => $this->translator->trans('global.structure_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            // interdit la suppression du ligne Autre
            if($affiliatedStructure->getDesignation() == "Autre"){
                return new JsonResponse(
                    ['message' => $this->translator->trans('affiliated_structure.archive_structure.delete_row_other')],
                    Response::HTTP_FORBIDDEN
                );
            }
            // Vérifie que la structure de rattachement n'a aucun utilisateur associé
            $affiliatedStructureUsers = $affiliatedStructure->getAffiliatedStructureUsers();
            $activesOperators = array_filter($affiliatedStructureUsers->toArray(), function ($affiliatedStructureUser) {
                return !$affiliatedStructureUser->getUser()?->isArchived();
            });

            if (!empty($activesOperators)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('affiliated_structure.archive_structure.delete_active_operators'),
                ], Response::HTTP_BAD_REQUEST);
            }

            $affiliatedStructure->setIsArchived(true);
            $this->entityManager->flush();

            // Retour de la réponse de succès
            return new JsonResponse(
                ["message" => $this->translator->trans('affiliated_structure.archive_structure.structure_deleted')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => $this->translator->trans('affiliated_structure.archive_structure.archive_structure_error') . $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

}