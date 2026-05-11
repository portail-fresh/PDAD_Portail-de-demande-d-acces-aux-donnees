<?php

namespace App\State\Processor;

use Exception;
use App\Entity\Cohort;
use App\Entity\Database;
use App\Enum\UserRoleEnum;
use App\Entity\UserProfile;
use App\Entity\TypeDocument;
use App\Entity\CohortDatabase;
use App\Service\CohortService;
use App\Service\GlobalService;
use App\Service\DocumentService;
use App\Repository\UserRepository;
use ApiPlatform\Metadata\Operation;
use App\Repository\CohortRepository;
use App\DBAL\Types\DocumentContextType;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\TypeDocumentRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CohortProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly GlobalService           $globalService,
        private readonly CohortRepository        $cohortRepository,
        private readonly UserRepository          $userRepository,
        private readonly EntityManagerInterface  $entityManager,
        private readonly DocumentService                $documentService,
        private readonly CohortService $cohortService,
        private readonly TypeDocumentRepository $typeDocumentRepository,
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

            case 'upsert-cohort':
                return $this->upsertCohort($request);

            case 'delete-cohort':
                return $this->deleteCohort($request);

            case 'assign-admin':
                return $this->assignAdministratorToCohort($requestData);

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
     * Traite l'enregistrement ou l'édition d'une nouvelle cohorte à partir des données fournies.
     */

    public function upsertCohort(Request $request): JsonResponse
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

            // Récupère ou crée la cohorte
            $id = $request->get('id') ?? null;
            $name = $request->get('name') ?? null;
            $acronym = $request->get('acronym');
            if (empty($acronym)) {
                $acronym = $request->get('name');
            }
            $responsableRaw = $request->get('responsable', '[]');
            $responsableArray = array_map('trim', explode(',', $responsableRaw));
            $responsable = implode(';', $responsableArray);
            $webSite = $request->get('webSite') ?? null;
            $description = $request->get('description') ?? null;
            $usersIds = $request->get('userIds') ? explode(',', $request->get('userIds')) : [];
            $uploadedFile = $request->files->get('document');
            $isDelete = (bool) $request->get('isDelete', false);

            if (empty($name)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' =>  $this->translator->trans('cohort.upsert_cohort.name_required'),
                ], Response::HTTP_BAD_REQUEST);
            }

            if ($id) { // modification
                $cohort = $this->entityManager->getRepository(Cohort::class)->find($id);
                if (!$cohort) {
                    return new JsonResponse([
                        'message' =>  $this->translator->trans('global.cohort_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
                $cohortDatabase = $cohort->getCohortDatabases()->first();
                $base = $cohortDatabase->getBase();
            
                $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());

            } else { //Ajout
                $cohort = new Cohort();
                $base = new Database();
                $cohortDatabase = new CohortDatabase();

                //si cohorte crée par un superadmin, ajouter dans la table userProfile en tant que superadmin
                /** @var \App\Entity\User $currentUser */
                if (in_array(UserRoleEnum::ROLE_SUPERADMIN->value, $currentUser->getRoles(), true)) {
                    $userProfile = new UserProfile();
                    $userProfile->setUser($currentUser);
                    $userProfile->setRole(UserRoleEnum::ROLE_SUPERADMIN);
                    $cohort->addUserProfile($userProfile);
                }
                // Création de type document autre par défaut
                $typeDocument = new TypeDocument();
                $typeDocument->setLabel('Autre');
                $typeDocument->setReference('other');
                $typeDocument->setCohort($cohort);
                $typeDocument->setIsArchived(false);
                $typeDocument->setDescription('Documents de type Autre');
                $cohort->addTypeDocument($typeDocument);
                $this->entityManager->persist($typeDocument);
                // Création de type document interne par défaut non modifiable non modifiable, utilisé pour les documents ne disposant pas d’un type spécifique
                $internalTypeDocument = new TypeDocument();
                $internalTypeDocument->setLabel('Documents internes');
                $internalTypeDocument->setReference('internal_document');
                $internalTypeDocument->setDescription('Documents internes');
                $internalTypeDocument->setCohort($cohort);
                $internalTypeDocument->setIsArchived(false);
                $cohort->addTypeDocument($internalTypeDocument);
                $this->entityManager->persist($internalTypeDocument);
            }

            // Mise à jour des champs de cohort + base
            $cohort->setName($name);
            $cohort->setResponsable($responsable);
            $cohort->setWebSite($webSite);
            $cohort->setAcronym($acronym);
            $cohort->setDescription($description);
            $base->setName($name);
            $base->setDescription($description);
            $cohortDatabase->setCohort($cohort);
            $cohortDatabase->setBase($base);

            // Vérifier si la cohorte existe déjà (a verifier)
            $existingCohort = $this->cohortRepository->findOneBy(['name' => $name]);
            if ($existingCohort  && $existingCohort->getId() !== $cohort->getId()) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.cohort_already_exists'),
                ], Response::HTTP_CONFLICT);
            }

                // Vérifie si une image est déjà associée à la cohorte
                // un cohort a un seul document de context "cohorte" (image de la cohorte)
                 $filteredDcouments = $cohort->getDocuments()->filter(function ($document) {
                     return $document->getContext() === DocumentContextType::COHORT;
                 });
                 $existingImage = $filteredDcouments->isEmpty() ? null : $filteredDcouments->last();
                
                if ($isDelete && $existingImage) {
                    $cohort->removeDocument($existingImage);
                    $this->entityManager->remove($existingImage);
                    $existingImage = null;
                }
               
            // Mise à jour image
            if ($uploadedFile) {
                // Ajouter fichier avec les verification de type document
                if (!$this->documentService->verifyTypeDocument($uploadedFile, true)) {
                    return new JsonResponse([
                        'message' =>  $this->translator->trans('global.invalid_file_type')
                    ], Response::HTTP_BAD_REQUEST);
                }
                $document = $this->documentService->addDocument($uploadedFile, DocumentContextType::COHORT, $internalTypeDocument, $existingImage);
                if (empty($existingImage)) {
                    $cohort->addDocument($document);
                }
            }
            $data['userIds'] = $usersIds;
            // Mise à jour des administrateurs : Asign admin to cohorts ou supression l'assignement :
            // appel au service cohort  pour utiliser la fonction d'assignement des admins à un cohort
            // Enregistrement
            $this->entityManager->persist($cohort);
            $this->cohortService->assignAdminsToCohort($cohort, $data);
            
            $this->entityManager->persist($base);
            $this->entityManager->persist($cohortDatabase);

            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $id ? $this->translator->trans('cohort.upsert_cohort.cohort_updated') : $this->translator->trans('cohort.upsert_cohort.cohort_created'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' =>  $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Gère l'assignation cohorte administrateur dans les deux sens et crée un compte administrateur en cas de nouvel utilisateur.
     */
    public function assignAdministratorToCohort(array $requestData): JsonResponse
    {
        try {
            // Authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            // Récupération type d’assignation
            $assignmentType = $requestData['assignmentType'];
            // Vérification du type assignement envoyé
            $assignmentAllowedTypes = ['admins-to-cohort', 'cohorts-to-admin'];
            if (!in_array($assignmentType, $assignmentAllowedTypes, true)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('cohort.assign_admin.assignment_type_invalid'),
                ], Response::HTTP_BAD_REQUEST);
            }
            // Vérification des paramètres envoyés
            $allowedKeys = ['userIds', 'cohortIds', 'assignmentType', 'firstname', 'lastname', 'email'];
            // Clés réellement présentes
            $providedKeys = array_keys($requestData);
            // Vérifie que toutes les clés reçues sont valides
            foreach ($providedKeys as $key) {
                if (!in_array($key, $allowedKeys, true)) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.unauthorized_key'),
                    ], Response::HTTP_BAD_REQUEST);
                }
            }
            // Récupération des identifiants cohortes
            $cohortIds = $requestData['cohortIds'];
            // Récupération des identifiants utilisateurs
            $userIds = $requestData['userIds'];

            if ($assignmentType === 'admins-to-cohort') {
                $cohort = $this->cohortRepository->findOneBy(['id' => $cohortIds[0]]);
                if (!$cohort) {
                    return new JsonResponse([
                        'status' => 'error',
                        'message' => $this->translator->trans('cohort.assign_admin.no_cohorts_provided'),
                    ], Response::HTTP_NOT_FOUND);
                }
                // Assignation des admins envoyés
                // appel au service cohort  pour utiliser la fonction d'assignement des admins à un cohort
                $this->cohortService->assignAdminsToCohort($cohort, $requestData);

                $message = $this->translator->trans('cohort.assign_admin.admins_assigned_to_cohort');
            } elseif ($assignmentType === 'cohorts-to-admin') {
                $userAdmin = $this->userRepository->find($userIds[0] ?? null);
                $newCohortIds = $requestData['cohortIds'] ?? [];

                if (!$userAdmin) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.user_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }

                if (empty($newCohortIds)) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('cohort.assign_admin.no_cohorts_provided'),
                    ], Response::HTTP_NOT_FOUND);
                }

                // appel au service cohort  pour utiliser la fonction d'assignement des cohorts à un admin
                $this->cohortService->assignCohortsToAdmin($userAdmin, $cohortIds);
                $message = $this->translator->trans('cohort.assign_admin.cohorts_assigned_to_admin');
            }

            // Enregistrement
            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $message,
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }



    /**
     * Archivage cohorte si pas d'applications liées en cours d'activité
     */
    public function deleteCohort(Request $request): JsonResponse
    {
        try {
            // Récupération de l'ID de la cohorte à partir des paramètres de la requête
            $cohortId = $request->get('id');

            if ($cohortId === null) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' => $this->translator->trans('cohort.cohort_id_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de l'entité Act à partir de son ID
            $cohort = $this->cohortRepository->find($cohortId);

            if ($cohort === null) {
                // La cohorte n'existe pas dans la base de données
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('cohort.cohort_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }

            // S'assurer que la cohorte ne possède pas de demandes actives avant de faire l'archifage
            $hasActiveApplications = $this->cohortRepository->hasActiveApplications($cohortId);
            // commenter pour eliminer tous restriction
            if ($hasActiveApplications) {
                // Si des demandes actives existent, on refuse l'archivage
                return new JsonResponse(
                    ['message' => $this->translator->trans('cohort.delete_cohort.active_request_in_progress')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Archivage de la cohorte
            $cohort->setIsArchived(true);
            $this->entityManager->flush();
            // Retour de la réponse de succès
            return new JsonResponse(
                ["message" => $this->translator->trans('cohort.delete_cohort.cohort_archived')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => $this->translator->trans('cohort.delete_cohort.archive_cohort_error'). $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

}
