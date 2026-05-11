<?php

namespace App\State\Processor;

use App\Entity\Cohort;
use App\Entity\DataCategory;
use App\Service\GlobalService;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\CohortRepository;
use App\Repository\DataCategoryRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

final class DataCategoryProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly GlobalService           $globalService,
        private readonly DataCategoryRepository  $dataCategoryRepository,
        private readonly EntityManagerInterface  $entityManager,
        private readonly CohortRepository  $cohortRepository,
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

            case 'upsert-data-category':
                return $this->editDataCategory($request, $requestData);

            case 'archive-data-category':
                return $this->archiveDataCategory($request);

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
     * Traite l'enregistrement ou l'édition d'une nouvelle catégorie de donnée  à partir des données fournies.
     * @param Request $request
     * @param array $requestData
     * @return JsonResponse
     */
    public function editDataCategory(Request $request, array $requestData): JsonResponse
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

            // Récupère ou crée la catégorie de donnés
            $id = $request->query->get('id') ? intval($request->query->get('id')) : null;
            $cohortId = $requestData['cohortId'];
            $cohort = $this->cohortRepository->find($cohortId);
            if (!$cohort) {
                throw new \RuntimeException($this->translator->trans('global.cohort_not_found'));
            }

            if ($id) {
                $dataCategory = $this->dataCategoryRepository->find(intval($id));
                if (!$dataCategory) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.data_category_not_found'),
                    ], Response::HTTP_NOT_FOUND);
                }
            } elseif (!empty($requestData['name'])) {
                $dataCategory = new DataCategory();
            } else {
                return new JsonResponse([
                    'message' => $this->translator->trans('data_category.upsert_data_category.name_required_for_creation'),
                ], Response::HTTP_BAD_REQUEST);
            }

            // Mise à jour des champs de base
            /** @var DataCategory $dataCategory */
            $dataCategory->setName($requestData['name']);
            if(isset($requestData['description'])) {
                $dataCategory->setDescription($requestData['description']);
            }

            // Vérifie que le nom n'est pas déjà utilisé par une catégorie de donnée non archivé (actif)
            $existingDataCategory = $this->dataCategoryRepository->findOneBy([
                'name' => $requestData['name'],
                'cohort' => $cohort,
                'isArchived' => false,
            ]);

            if ($existingDataCategory && $existingDataCategory->getId() !== $dataCategory->getId()) {
                return new JsonResponse([
                    'message' => $this->translator->trans('data_category.upsert_data_category.data_category_duplicate'),
                ], Response::HTTP_CONFLICT);
            }

            if (isset($requestData['cohortId'])) {
                $cohort = $this->entityManager->getRepository(Cohort::class)->find($requestData['cohortId']);
                if (!$cohort) {
                    return new JsonResponse([
                        'message' => 'Cohorte introuvable.',
                    ], Response::HTTP_NOT_FOUND);
                }

                $dataCategory->setCohort($cohort);
            }
            // Enregistrement
            $this->entityManager->persist($dataCategory);
            $this->entityManager->flush();

            return new JsonResponse([
                'message' => $id ? $this->translator->trans('data_category.upsert_data_category.data_category_updated') : $this->translator->trans('data_category.upsert_data_category.data_category_created'),
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Archivage catégorie de données
     */
    public function archiveDataCategory(Request $request): JsonResponse
    {
        try {
            // Récupération de l'ID de la catégorie de données à partir des paramètres de la requête
            $userId = $request->get('id');

            if ($userId === null) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' => "L'ID de la catégorie de données est requis !"],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de la catégorie de données  à partir de son ID
            $dataCategory = $this->dataCategoryRepository->find($userId);

            if ($dataCategory === null) {
                // La catégorie de données n'existe pas dans la base de données
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('global.user_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }
            //  Vérification de l'attribution d'une catégorie de données à une application
            $hasRelatedApplication = $this->dataCategoryRepository->hasRelatedApplication($dataCategory->getId());
            if($hasRelatedApplication) {
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('data_category.block_archive_data_category')],
                    Response::HTTP_BAD_REQUEST
                );
            }
            // Archivage de la catégorie de données
            $dataCategory->setIsArchived(true);
            $this->entityManager->flush();


            // Retour de la réponse de succès
            return new JsonResponse(
                ["message" => $this->translator->trans('data_category.archive_data_category')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => "Une erreur s'est produite lors de l'archifage de la catégorie de données : " . $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
