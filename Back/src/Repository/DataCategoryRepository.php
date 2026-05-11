<?php

namespace App\Repository;

use App\Entity\DataCategory;
use App\Service\PaginationService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DataCategory>
 */
class DataCategoryRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,

    ) {
        parent::__construct($registry, DataCategory::class);
    }
    /**
     * Récupère une liste paginée de catégories de données en fonction des paramètres spécifiés
     */
    public function getDataCategoryFullList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];

        // Requête principale avec jointures
        $queryBuilder = $this->createQueryBuilder('dc')
            ->leftJoin('dc.cohort', 'cohort');

        $queryBuilder
            ->Where('cohort.id = :cohortId')
            ->andWhere('dc.isArchived IS NULL or dc.isArchived = :isArchived')
            ->setParameter('isArchived', false)
            ->setParameter('cohortId', $parameters['cohortId'])
            ->select('dc.id, dc.name, dc.description, dc.createdAt');

        // Tri
        if ($orderBy && $direction) {
            $queryBuilder->orderBy('dc.' . $orderBy, $direction);
        }

        // Filtres
        foreach ($search as $field => $value) {
            if (!in_array($field, ['name', 'description'])) {
                throw new \InvalidArgumentException(sprintf('Le champ "%s" n\'est pas autorisé dans la recherche.', $field));
            }

            // Filtre par description de la catégorie de donnée
            if ($field === 'name' && $value !== '') {
                $paramName = 'name';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(dc.name)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }

            // Filtre par description de la catégorie de donnée
            if ($field === 'description' && $value !== '') {
                $paramName = 'description';
                $descriptionValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(dc.description)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $descriptionValue . '%');
            }
        }
        $results = $queryBuilder->getQuery()->getArrayResult();
        foreach ($results as &$item) {
            if (isset($item['createdAt']) && $item['createdAt'] instanceof \DateTimeInterface) {
                $item['createdAt'] = $item['createdAt']->format(\DateTime::ATOM);
            }
        }

        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $results = $this->paginationService->paginateArray($results, $page, $itemsPerPage);
        }

        return $results;
    }


    /**
     * Récupère une liste simple de catégories de données en fonction des paramètres spécifiés
     */
    public function getDataCategoryCompactList(array $params): array
    {
        $cohortId = $params['cohortId'] ?? null;
        $databaseId = $params['databaseId'] ?? null;

        // Construction de la requête de base avec sélection minimale
        $queryBuilder = $this->createQueryBuilder('dc')
            ->leftJoin('dc.cohort', 'cohort')
            ->where('dc.isArchived IS NULL OR dc.isArchived = :isArchived')
            ->setParameter('isArchived', false);

        // Choix dynamique des champs retournés
        if ($databaseId !== null) {
            // value / label si filtrage par base de données
            $queryBuilder->select('dc.id AS value, dc.name AS label');
        } else {
            // id / name par défaut
            $queryBuilder->select('dc.id, dc.name');
        }

        // Filtrage par cohorte si précisé
        if ($cohortId !== null) {
            $queryBuilder
                ->andWhere('cohort.id = :cohortId')
                ->setParameter('cohortId', $cohortId);
        }
        // Sinon filtrage par base de données via les cohortes
        elseif ($databaseId !== null) {
            $queryBuilder
                ->leftJoin('cohort.cohortDatabases', 'cohortDatabase')
                 ->leftJoin('cohortDatabase.base', 'database')
                ->andWhere('database.id = :databaseId')
                ->setParameter('databaseId', $databaseId);
        }
        // par ordre alphabétique
        $queryBuilder->orderBy('dc.name', 'ASC');

        // Exécution et retour des résultats sous forme de tableau
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Cette fonction permet la vérification de l'attribution d'une catégorie de données à une application
     *
     * @param integer $dataCategoryId
     * @return boolean
     */
    public function hasRelatedApplication(int $dataCategoryId): bool
    {
        $qb = $this->createQueryBuilder('dc');

        $qb->select('1')
            ->innerJoin('dc.applications', 'app')
            ->where('dc.id = :document_id')
            ->setParameter('document_id', $dataCategoryId)
            ->setMaxResults(1);

        return (bool) $qb->getQuery()->getOneOrNullResult();
    }
}
