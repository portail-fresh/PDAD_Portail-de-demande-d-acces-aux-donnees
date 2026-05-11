<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Cohort;
use App\Enum\UserRoleEnum;
use App\Service\PaginationService;
use Doctrine\Persistence\ManagerRegistry;
use App\DBAL\Types\ApplicationStatusesType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Cohort>
 */
class CohortRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,

    ) {
        parent::__construct($registry, Cohort::class);
    }

    /**
     * @param $cohortId
     * @return bool
     */
    public function hasActiveApplications(int $cohortId): bool
    {
        $count = $this->createQueryBuilder('c')
            ->select('COUNT(app.id)')
            ->leftJoin('c.cohortDatabases', 'cdb')
            ->leftJoin('cdb.base', 'db')
            ->leftJoin('db.applications', 'app')
            ->where('c.id = :cohortId')
            ->andWhere('app.applicationStatus NOT IN (:statuses)')
            ->setParameter('cohortId', $cohortId)
            ->setParameter('statuses', [
                ApplicationStatusesType::REJECTED,
                ApplicationStatusesType::DATA_TRANSMITTED,
            ])
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Récupère la dernière cohorte active (non archivée)
     * à laquelle appartient l'utilisateur donné.
     *
     * @param User $user L'utilisateur concerné
     * @return Cohort|null La dernière cohorte active, ou null si aucune
     */
    public function getLastActiveCohort(User $user): ?Cohort
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.users', 'u')
            ->where(':user MEMBER OF c.users')
            ->andWhere('c.isArchived = :isArchived')
            ->setParameter('user', $user)
            ->setParameter('isArchived', false)
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Retourne la dernière cohorte active (non archivée)
     * dans laquelle l'utilisateur est impliqué en tant que chercheur,
     *
     * @param User $user L'utilisateur concerné
     * @return Cohort|null La dernière cohorte active, ou null si aucune
     */
    public function getLastActiveCohortResearcher(User $user): ?Cohort
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.cohortDatabases', 'cd')
            ->leftJoin('cd.applications', 'app')
            ->where('app.researcher = :user')
            ->setParameter('user', $user)
            ->andWhere('app.isArchived = :isArchived')
            ->setParameter('isArchived', false)
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Récupère une liste paginée de cohortes en fonction des paramètres spécifiés
     */
    public function getCohortsList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? 1;
        $itemsPerPage = $parameters['itemsPerPage'] ?? 10;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $currentUser = $parameters['currentUser'];
        $myCohorts = $parameters['myCohorts']; // Filtre pour retourner les cohortes dont l'utilisateur connecté est administrateur
        // Requête principale avec jointures
        $queryBuilder = $this->createQueryBuilder('c')
            ->leftJoin('c.userProfiles', 'p')
            ->leftJoin('p.user', 'u')
            ->leftJoin('c.themes', 't')
            ->andWhere('p.isArchived = :isArchived')
            ->addSelect('p')
            ->addSelect('partial u.{id, email, firstname, lastname}')
            ->addSelect('partial t.{id, name, description}')
            ->setParameter('isArchived', false);

        // Si le filtre "myCohorts" est activé, on ne retourne que les cohortes dont l'utilisateur connecté est l'administrateur
        
        if ($myCohorts) {
            $queryBuilder
                ->andWhere('EXISTS (
                    SELECT mp
                    FROM App\Entity\UserProfile mp
                    JOIN mp.user mu
                    WHERE mp.cohort = c
                    AND mu = :currentUser
                    AND mp.role LIKE :role
                    AND mp.isArchived = :up_isArchived
                )')
                ->setParameter('currentUser', $currentUser)
                ->setParameter('role', 'ROLE_ADMIN')
                ->setParameter('up_isArchived', false);

        }


        // Tri
        if ($orderBy && $direction) {
            $queryBuilder->orderBy('c.' . $orderBy, $direction);
        }

        // Filtres
        foreach ($search as $field => $value) {
            // Filtre par Identifiant(s) de thème(s)
            if ($field === 'themeIds') {
                $themeIds = json_decode($value, true);
                if (is_array($themeIds)) {
                    $orX = $queryBuilder->expr()->orX();

                    foreach ($themeIds as $index => $themeId) {
                        $paramName = 'themeId_' . $index;
                        $orX->add(":$paramName MEMBER OF c.themes");
                        $queryBuilder->setParameter($paramName, $themeId);
                    }

                    $queryBuilder->andWhere($orX);
                }
            }
            // Filtre par Identifiant(s) administrateur(s)
            if ($field === 'userIds') {
                $ids = json_decode($value, true);
                if (is_array($ids)) {
                     $queryBuilder
                        ->andWhere('EXISTS (
                            SELECT up
                            FROM App\Entity\UserProfile up
                            JOIN up.user usr
                            WHERE up.cohort = c
                            AND usr.id IN (:userIds)
                            AND up.role LIKE :role
                            AND up.isArchived = :isArchived
                        )')
                        ->setParameter('userIds', $ids)
                        ->setParameter('role', 'ROLE_ADMIN')
                        ->setParameter('isArchived', false);

                }
            }

            // Filtre par nom de la cohorte
            if ($field === 'name'  && $value !== '') {
                $paramName = 'name';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(c.name)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }
        
            if ($field === 'databaseId' && !empty($value)) {
                $queryBuilder
                    ->leftJoin('c.cohortDatabases', 'cd')
                    ->leftJoin('cd.base', 'b')
                    ->andWhere('b.id = :databaseId')
                    ->setParameter('databaseId', (int)$value);
            }

            // Filtre par type de la cohorte archivée ou active
            $isArchived = null;
            if (isset($search['isArchived'])) {
                $value = strtolower($search['isArchived']);
                if ($value === 'true') {
                    $isArchived = true;
                } elseif ($value === 'false') {
                    $isArchived = false;
                }
                $queryBuilder->andWhere('c.isArchived = :cohortArchived')
                ->setParameter('cohortArchived', $isArchived);
            }

            // Filtre par description de la cohorte
            if ($field === 'description'  && $value !== '') {
                $paramName = 'description';
                $descriptionValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(c.description)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $descriptionValue . '%');
            }
        }
        $results = $queryBuilder->getQuery()->getArrayResult();

        $flattenedResults = array_map(function ($item) use ($currentUser) {
            $adminData = [];
            $currentUserRoles = [];
            $responsablesString= !empty($item['responsable']) ? $item['responsable'] : '';
            $responsables = explode(';', $responsablesString);
            $responsableList = [];
            foreach ($responsables as $responsable) {
                 $responsableList[] = trim($responsable);
            }
            // Cohorte data
            $cohort = [
                'id' => $item['id'],
                'name' => $item['name'],
                'isArchived' => $item['isArchived'],
                'acronym' => !empty($item['acronym']) ? $item['acronym'] : $item['name'],
                'responsable' => $responsableList,
                'webSite' => !empty($item['webSite']) ? $item['webSite'] : '',
                'description' => $item['description'],
                'createdAt' => isset($item['createdAt']) && $item['createdAt'] instanceof \DateTimeInterface
                    ? $item['createdAt']->format('Y-m-d H:i:s') : null,
                'updatedAt' => isset($item['updatedAt']) && $item['updatedAt'] instanceof \DateTimeInterface
                    ? $item['updatedAt']->format('Y-m-d H:i:s') : null,
                'themes' => $item['themes'] ?? [],
            ];
            // Récupérer chaque user et son admin
            foreach ($item['userProfiles'] ?? [] as $profile) {
                $role = $profile['role'] ?? null;
                $user = $profile['user'] ?? null;
                if (!$user) {
                    continue;
                }
                if ($role === UserRoleEnum::ROLE_ADMIN && !$profile['isArchived']) {
                    $adminData[] = [
                        'id' => $user['id'],
                        'email' => $user['email'],
                        'firstname' => $user['firstname'],
                        'lastname' => $user['lastname'],
                    ];
                }

                if ($user['id'] === $currentUser?->getId() && !$profile['isArchived']) {
                    $currentUserRoles[] = $role;
                }
            }


            // Ajouter les admins à l'objet final
            $cohort['administrators'] = $adminData;
            $cohort['currentUserRoles'] = $currentUserRoles;

            return $cohort;
        }, $results);



        $flattenedResults = $this->paginationService->paginateArray($flattenedResults, $page, $itemsPerPage);
        return $flattenedResults;
    }
        
    /**
     * Méthode qui retourne la liste de cohortes utilisé pour les filtres (identifiant + nom de la cohorte)
     *
     * @return array
     */
    public function getCohortsCompactList(): array
    {
        $queryBuilder = $this->createQueryBuilder('c');

        $queryBuilder
            ->select("c.id, c.name,
            CASE
            WHEN c.acronym IS NULL OR c.acronym = ''
            THEN c.name
            ELSE c.acronym
        END AS acronym");
        $queryBuilder->andWhere('c.isArchived = false')
        ->orderBy('c.name', 'ASC');

        return $queryBuilder->getQuery()->getArrayResult();
    }
}
