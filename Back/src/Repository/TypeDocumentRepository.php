<?php

namespace App\Repository;

use App\Service\PaginationService;
use App\Entity\TypeDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeDocument>
 */
class TypeDocumentRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,
    ) {
        parent::__construct($registry, TypeDocument::class);
    }
    
    /**
     * Cette fonction retourne la liste des types de documents
     * @param array $parameters
     * @return array
     */
    public function getTypes(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'id';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $cohortId = $parameters['cohortId'] ?? null;

        // Create QueryBuilder
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.cohort', 'cohort')
            ->where('t.isArchived IS NULL OR t.isArchived = :isArchived')
            ->andWhere('t.reference NOT LIKE :reference OR t.reference IS NULL')
            ->setParameter('isArchived', false)
            ->setParameter('reference', 'internal_document');


        //  Filtrer par cohorte
        if ($cohortId !== null) {
            $qb->andWhere('cohort.id = :cohortId')
                ->setParameter('cohortId', $cohortId);
        }

        if (!empty($orderBy) && !empty($direction)) {
            $qb->orderBy('t.' . $orderBy, $direction);
        }

        // Apply ordering if applicable
        if (!empty($orderBy) && !empty($direction)) {
            $qb->orderBy('t.' . $orderBy, $direction);
        }
        // Filtrage par nom de famille si fourni
        if (!empty($search)) {
            foreach ($search as $field => $value) {
                // Filtre par nom de la cohorte
                if ($field === 'label') {
                    $paramName = 'label';
                    $nameValue = trim(mb_strtolower($value));
                    $qb->andWhere(
                        $qb->expr()->like('LOWER(t.label)', ':' . $paramName)
                    );
                    $qb->setParameter($paramName, '%' . $nameValue . '%');
                }
                // Filtre par description
                if ($field === 'description') {
                    $paramName = 'description';
                    $nameValue = trim(mb_strtolower($value));
                    $qb->andWhere(
                        $qb->expr()->like('LOWER(t.description)', ':' . $paramName)
                    );
                    $qb->setParameter($paramName, '%' . $nameValue . '%');
                }
            }
        }
        $results = $qb->getQuery()->getArrayResult();

        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $results = $this->paginationService->paginateQuery($qb, $page, $itemsPerPage);
        }
        return $results;
    }

    /**
     * Récupère une liste minialiste des type de documents
     */
    public function getTypeDocumentsCompactList(?string $cohortId, ?bool $allDocumentTypes): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('t')
            ->select('t.id', 't.label')
            ->where('t.isArchived IS NULL OR t.isArchived = :isArchived')
            ->setParameter('isArchived', false)
           ;

        if ($cohortId) {
            $queryBuilder->leftJoin('t.cohort', 'cohort')
                ->andWhere('cohort.id = :cohortId')
                ->setParameter('cohortId', $cohortId);
        }
        // Si pas tous les types documents sont demandés on exclut le type interne
        if(!$allDocumentTypes) {
             $queryBuilder
                ->andWhere('t.reference NOT LIKE :reference OR t.reference IS NULL')
                 ->setParameter('reference', 'internal_document');
        }

        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }

    public function getInternalTypeDocumentByCohort(int $cohortId): ?TypeDocument
    {
        return $this->createQueryBuilder('td')
            ->leftJoin('td.cohort', 'c')
            ->where('td.reference LIKE :reference')
            ->andWhere('c.id = :cohortId')
            ->setParameter('cohortId', $cohortId)
            ->setParameter('reference', 'internal_document')
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    /**
     * Cette fonction permet la vérification de l'attribution du type de document à un document
     *
     * @param integer $typeDocumentId
     * @return boolean
     */
    public function hasRelatedDocuments(int $typeDocumentId): bool
    {
        $qb = $this->createQueryBuilder('td');

        $qb->select('1')
            ->innerJoin('td.documents', 'd')
            ->where('td.id = :type_document_id')
            ->setParameter('type_document_id', $typeDocumentId)
            ->setMaxResults(1);

        return (bool) $qb->getQuery()->getOneOrNullResult();
    }
    
}
