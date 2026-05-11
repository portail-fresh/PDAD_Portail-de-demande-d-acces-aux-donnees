<?php

namespace App\Repository;

use App\Entity\AffiliatedStructure;
use App\Service\PaginationService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliatedStructure>
 */
class AffiliatedStructureRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,

    )
    {
        parent::__construct($registry, AffiliatedStructure::class);
    }

        
    /**
     * Récupère la liste des structures d'affiliation.
     *
     * @return array
     */
    public function getAffiliatedStructureCompactList(): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('s.id', 's.designation')
            ->orderBy('CASE WHEN s.designation = :autre THEN 1 ELSE 0 END', 'ASC')
            ->addOrderBy('s.designation', 'ASC') // Tri alphabétique pour les autres
            ->where('s.isArchived = :isArchived')
            ->setParameter('isArchived', false)
            ->setParameter('autre', 'Autre');

        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Récupère les désignations des structures de rattachement pour une liste d'IDs donnés.
     *
     * @param array $ids Liste des IDs des structures de rattachement
     * @return array Tableau contenant les désignations des structures
     */
    public function getAffiliatedStructuresByIds(array $ids): array
    {
        if (empty($ids)) {
            return []; // Retourner un tableau vide si aucun ID n'est fourni
        }

        // Construire la requête pour récupérer les structures de rattachement par leurs IDs
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('s.id, s.designation as name') // Sélectionner l'ID et designation du structure de ratatchement
            ->where('s.id IN (:ids)')
            ->setParameter('ids', $ids);

        // Retourner les objets structures d'affiliation contenant id et name
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Récupère la liste des structures de rattachements
     * @param array $parameters
     * @return array
     */
    public function getAffiliatedStructureList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];

        // Requête principale avec jointures
        $queryBuilder = $this->createQueryBuilder('a')
            ->select('partial a.{id,createdAt, designation, isArchived, description}')
            ->where('a.isArchived = :isArchived')
            ->setParameter('isArchived', false)
        ;

        // Tri
        if ($orderBy && $direction) {
            $queryBuilder->orderBy('a.' . $orderBy, $direction);
        }


        // Filtres
        foreach ($search as $field => $value) {
            $allowedFields = ['designation', 'description', 'createdAt'];

            if (!in_array($field, $allowedFields, true)) {
                throw new \InvalidArgumentException(sprintf('Le champ avec nom %s" n\'est pas autorisé dans la recherche.', $field));
            }

            // Filtre par titre du document
            if ($field === 'designation'  && $value !== '') {
                $paramName = 'designation';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(a.designation)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }

            // Filtre par description du document
            if ($field === 'description'  && $value !== '') {
                $paramName = 'description';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(a.description)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }
            // Filtre par date de création exacte
            if ($field === 'createdAt' && $value !== '') {
                $dateStart = $value . ' 00:00:00';
                $dateEnd = $value . ' 23:59:59';

                $queryBuilder
                    ->andWhere('a.createdAt BETWEEN :dateStart AND :dateEnd')
                    ->setParameter('dateStart', $dateStart)
                    ->setParameter('dateEnd', $dateEnd);
            }


        }
        $results = $queryBuilder->getQuery()->getArrayResult();

        $flattenedResults = array_map(function ($item) {
            // Structure de rattachement data
            return [
                'id' => $item['id'],
                'designation' => $item['designation'],
                'description' => $item['description'],
                'createdAt' => isset($item['createdAt'])
                    ? ($item['createdAt'])->format(\DateTime::ATOM)
                    : null,

            ];
        }, $results);

        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $flattenedResults = $this->paginationService->paginateArray($flattenedResults, $page, $itemsPerPage);
        }

        return $flattenedResults;

    }
}
