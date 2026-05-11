<?php

namespace App\Repository;

use App\Entity\Theme;
use App\Service\PaginationService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Theme>
 */
class ThemeRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,
    ) {
        parent::__construct($registry, Theme::class);
    }

    
    /**
     * Cette fonction permet de retourner la liste des thèmes avec la possibilité
     * @param array $parameters
     * @return array
     */
    public function getThemeList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $cohortId = $parameters['cohortId'];

        // Create QueryBuilder
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.cohort', 'c')
            ->addSelect('c')
            ->where('t.isArchived IS NULL OR t.isArchived = :isArchived')
            ->setParameter('isArchived', false);


        //  Filtrer par cohorte
        if ($cohortId !== null) {
            $qb->andWhere('c.id = :cohortId')
                ->setParameter('cohortId', $cohortId);
        }

        // Apply ordering if applicable
        if (!empty($orderBy) && !empty($direction)) {
            $qb->orderBy('t.' . $orderBy, $direction);
        }
        // Filtrage par nom de famille si fourni
        if (!empty($search)) {
            foreach ($search as $field => $value) {
                // Filtre par nom de la cohorte
                if ($field === 'name') {
                    $paramName = 'name';
                    $nameValue = trim(mb_strtolower($value));
                    $qb->andWhere(
                        $qb->expr()->like('LOWER(t.name)', ':' . $paramName)
                    );
                    $qb->setParameter($paramName, '%' . $nameValue . '%');
                }
                // Filtre par description de la cohorte
                if ($field === 'description') {
                    $paramName = 'description';
                    $descriptionValue = trim(mb_strtolower($value));
                    $qb->andWhere(
                        $qb->expr()->like('LOWER(t.description)', ':' . $paramName)
                    );
                    $qb->setParameter($paramName, '%' . $descriptionValue . '%');
                }
            }
        }
        $results = $qb->getQuery()->getArrayResult();
        foreach ($results as &$item) {
            if (isset($item['cohort']) && empty($item['cohort']['acronym'])) {
                $item['cohort']['acronym'] = $item['cohort']['name'];
            }
        }

        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $results = $this->paginationService->paginateQuery($qb, $page, $itemsPerPage);
        }
        return $results;
    }

    /**
     * Récupère une liste simple de themes en fonction des paramètres spécifiés
     */
    public function getDataThemeCompactList(array $params): array
    {
        $cohortId = $params['cohortId'] ?? null;
        $databaseId = $params['databaseId'] ?? null;

        // Construction de la requête de base avec sélection minimale
        $queryBuilder = $this->createQueryBuilder('theme')
            ->leftJoin('theme.cohort', 'cohort')
            ->where('theme.isArchived IS NULL OR theme.isArchived = :isArchived')
            ->setParameter('isArchived', false);

        // Choix dynamique des champs retournés
        if ($databaseId !== null) {
            // value / label si filtrage par base de données
            $queryBuilder->select("theme.id AS value, theme.name AS label, CASE 
            WHEN cohort.acronym IS NULL OR cohort.acronym = '' 
            THEN cohort.name 
            ELSE cohort.acronym 
         END AS acronym");
        } else {
            // id / name par défaut
            $queryBuilder->select("theme.id, theme.name, CASE 
            WHEN cohort.acronym IS NULL OR cohort.acronym = '' 
            THEN cohort.name 
            ELSE cohort.acronym 
         END AS acronym");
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
        //par ordre alphabétique
        $queryBuilder->orderBy('theme.name', 'ASC');
        // Exécution et retour des résultats sous forme de tableau
        return $queryBuilder->getQuery()->getArrayResult();
    }

   /**
     * Cette fonction permet la vérification de l'attribution d'un thème à une application
     *
     * @param integer $themeId
     * @return boolean
     */
    public function hasRelatedApplication(int $themeId): bool
    {
        $qb = $this->createQueryBuilder('t');

        $qb->select('1')
            ->innerJoin('t.applications', 'app')
            ->where('t.id = :theme_id')
            ->setParameter('theme_id', $themeId)
            ->setMaxResults(1);

        return (bool) $qb->getQuery()->getOneOrNullResult();
    }
}
