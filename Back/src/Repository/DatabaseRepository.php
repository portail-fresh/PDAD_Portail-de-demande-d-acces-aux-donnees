<?php

namespace App\Repository;

use App\Entity\Database;
use App\Service\PaginationService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Database>
 */
class DatabaseRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,
    ) {
        parent::__construct($registry, Database::class);
    }

        
    /**
     * Liste des bases de données
     * @param array $parameters
     * @return array
     */
    public function getDatabaseList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'name';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];

        // Création QueryBuilder
        $qb = $this->createQueryBuilder('database')
            ->leftJoin('database.cohortDatabases', 'cohortDatabase')
            ->leftJoin('cohortDatabase.cohort', 'cohort')
            ->addSelect('partial cohort.{id, name}');

        // Tri
        if (!empty($orderBy) && !empty($direction)) {
            $qb->orderBy('database.' . $orderBy, $direction);
        }
        // Filtrage par nom de base si fourni
        if (!empty($search)) {
            foreach ($search as $field => $value) {
                // Filtre par nom de la base
                if ($field === 'name') {
                    $paramName = 'name';
                    $nameValue = trim(mb_strtolower($value));
                    $qb->andWhere(
                        $qb->expr()->like('LOWER(database.name)', ':' . $paramName)
                    );
                    $qb->setParameter($paramName, '%' . $nameValue . '%');
                }

                if ($field === 'cohortIds') {
                    $ids = json_decode($value, true);
                    if (is_array($ids)) {
                        $qb->leftJoin('database.cohorts', 'cFilter') // jointure dédiée pour filtrer
                        ;

                        $qb->andWhere('cFilter.id IN (:cohIds)')
                            ->setParameter('cohIds', $ids);
                    }
                }
            }
        }
        $results = $qb->getQuery()->getArrayResult();
        foreach ($results as &$item) {
            if (isset($item['createdAt']) && $item['createdAt'] instanceof \DateTimeInterface) {
                $item['createdAt'] = $item['createdAt']->format(\DateTime::ATOM);
            }

            if (isset($item['updatedAt']) && $item['updatedAt'] instanceof \DateTimeInterface) {
                $item['updatedAt'] = $item['updatedAt']->format(\DateTime::ATOM);
            }
        }
        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $results = $this->paginationService->paginateQuery($qb, $page, $itemsPerPage);
        }
        return $results;
    }

    /* Retourner une liste minimaliste de les base de données avec condition isArchived */
    public function getDatabaseCompactList(bool $isArchived = true): array
    {
        $queryBuilder = $this->createQueryBuilder('database')
            ->select('DISTINCT database.id, database.name');
            if(!$isArchived) {
                $queryBuilder->leftJoin('database.cohortDatabases', 'cd')
                    ->leftJoin('cd.cohort', 'c', 'WITH', 'c.isArchived IS NULL OR c.isArchived = false')
                    ->andWhere('c.id IS NOT NULL');
            }
           $queryBuilder->orderBy('database.name', 'ASC');

        return $queryBuilder->getQuery()->getArrayResult();
    }
}
