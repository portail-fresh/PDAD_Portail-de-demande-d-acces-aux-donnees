<?php

namespace App\Repository;

use App\Enum\UserRoleEnum;
use App\Entity\UserProfile;
use App\DBAL\Types\TrackerType;
use App\Service\PaginationService;
use Doctrine\Persistence\ManagerRegistry;
use App\DBAL\Types\ApplicationStatusesType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<UserProfile>
 */
class UserProfileRepository extends ServiceEntityRepository
{
    private $paginationService;
    public function __construct(
        ManagerRegistry $registry,
        PaginationService $paginationService
    ) {
        parent::__construct($registry, UserProfile::class);
        $this->paginationService = $paginationService;
    }

    public function getOperatorsCompactList(int $cohortId): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('p')
            ->select('u.id', 'u.firstname', 'u.lastname')
            ->leftJoin('p.user', 'u')
            ->leftJoin('p.cohort', 'c')
            ->where('p.isArchived IS NULL OR p.isArchived = false')
            ->andWhere('p.role = :role')
            ->andWhere('c.id = :cohortId')
            ->setParameter('role', UserRoleEnum::ROLE_OPERATOR->value)
            ->setParameter('cohortId', $cohortId)
            ->orderBy('u.firstname', 'ASC'); // Tri alphabétique par firstname


        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Operation pour récuperer la liste des intervenants
     * @param array $params
     * @return array
     */
    public function getOperatorList(array $params): array
    {
        $page = $params['nbPage'];
        $itemsPerPage = $params['itemsPerPage'];
        $orderBy = $params['orderBy'];
        $direction = $params['orderDirection'];
        $cohortId = $params['cohortId'];
        $search = $params['search'] ?? [];

        $qb = $this->createQueryBuilder('p')
            ->select(
                'u.id AS userId',
                'p.id AS userProfileId',
                'u.firstname',
                'u.lastname',
                'u.email',
                's.id AS structureId',
                's.designation AS structureName',
                'c.id AS committeeId',
                'c.name AS committeeTitle'
            )
            ->leftJoin('p.user', 'u')
            ->leftJoin('u.affiliatedStructureUsers', 'asu')
            ->leftJoin('asu.affiliatedStructure', 's')
            ->leftJoin('p.committeeUserProfiles', 'cup')
            ->leftJoin(
                'cup.committee',
                    'c',
                    'WITH',
                    'c.isArchived = false'
                )
            ->leftjoin('p.cohort', 'coh')
            ->where('u.isArchived IS NULL OR u.isArchived = false')
            ->andWhere('p.isArchived IS NULL OR p.isArchived = false')
            ->andWhere('coh.id = :cohortId')
            ->andWhere('p.role = :role')
            ->setParameter('cohortId', $cohortId)
            ->setParameter('role', UserRoleEnum::ROLE_OPERATOR->value);

        // Sous-requête pour filtrer par structures sans perdre les autres structures
        if (!empty($search['affiliatedStructuresIds'])) {
            $ids = json_decode($search['affiliatedStructuresIds'], true);
            if (is_array($ids) && !empty($ids)) {
                $subQb = $this->createQueryBuilder('p2')
                    ->select('p2.id')
                    ->join('p2.user', 'u2')
                    ->leftJoin('u2.affiliatedStructureUsers', 'asu2')
                    ->leftJoin('asu2.affiliatedStructure', 's2')
                    ->where('s2.id IN (:structuresIds)');

                $qb->andWhere($qb->expr()->in('p.id', $subQb->getDQL()));
                $qb->setParameter('structuresIds', $ids);
            }
        }

        // Sous-requête pour filtrer par structures sans perdre les autres committees
        if (!empty($search['committeesIds'])) {
            $ids = json_decode($search['committeesIds'], true);
            if (is_array($ids) && !empty($ids)) {
                $subQbCommittees = $this->createQueryBuilder('p3')
                    ->select('p3.id')
                    ->leftJoin('p3.committeeUserProfiles', 'cup3')
                    ->leftJoin('cup3.committee', 'c3')
                    ->where('c3.id IN (:committeesIds)');

                $qb->andWhere($qb->expr()->in('p.id', $subQbCommittees->getDQL()));
                $qb->setParameter('committeesIds', $ids);
            }
        }

        // Autres filtres sur firstname, lastname, email (idem avant)
        if (!empty($search['email'])) {
            $qb->andWhere('u.email LIKE :email')
                ->setParameter('email', '%' . trim($search['email']) . '%');
        }
        if (!empty($search['firstname'])) {
            $qb->andWhere('u.firstname LIKE :firstname')
                ->setParameter('firstname', '%' . trim($search['firstname']) . '%');
        }
        if (!empty($search['lastname'])) {
            $qb->andWhere('u.lastname LIKE :lastname')
                ->setParameter('lastname', '%' . trim($search['lastname']) . '%');
        }

        // Tri
        $orderByField = match ($orderBy) {
            'firstname' => 'u.firstname',
            'lastname' => 'u.lastname',
            'email' => 'u.email',
            default => 'u.createdAt',
        };
        $qb->orderBy($orderByField, $direction);

        // Exécution et regroupement (post-processing)
        $results = $this->paginationService->paginateQueryWithPaginator($qb, $page, $itemsPerPage);
        $rawResults = $results['data'];

        $groupedResults = [];
        foreach ($rawResults as $row) {
            $userId = $row['userId'];
            if (!isset($groupedResults[$userId])) {
                $groupedResults[$userId] = [
                    'id' => $userId,
                    'userProfileId' => $row['userProfileId'],
                    'firstname' => $row['firstname'],
                    'lastname' => $row['lastname'],
                    'email' => $row['email'],
                    'affiliatedStructures' => [],
                    'committees' => [],
                ];
            }

            if ($row['structureId'] !== null) {
                $exists = false;
                foreach ($groupedResults[$userId]['affiliatedStructures'] as $structure) {
                    if ($structure['id'] === $row['structureId']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $groupedResults[$userId]['affiliatedStructures'][] = [
                        'id' => $row['structureId'],
                        'name' => $row['structureName'],
                    ];
                }
            }

            if ($row['committeeId'] !== null) {
                $exists = false;
                foreach ($groupedResults[$userId]['committees'] as $committee) {
                    if ($committee['id'] === $row['committeeId']) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $groupedResults[$userId]['committees'][] = [
                        'id' => $row['committeeId'],
                        'name' => $row['committeeTitle'],
                    ];
                }
            }
        }

        $finalResults = array_values($groupedResults);
        $results['data'] = $finalResults;

        return $results;
    }


    /**
     * Récupération des administrateurs actives d'une cohorte
     *
     * @param integer $cohortId
     * @return array
     */
    public function getCohortAdministrators(int $cohortId): array {
         $queryBuilder = $this->createQueryBuilder('p')
            ->select('DISTINCT p')
            ->leftJoin('p.cohort', 'c')
            ->where('p.isArchived = :isArchived')
            ->andWhere('p.role like :roleAdmin')
            ->setParameter('isArchived', false)
            ->setParameter('roleAdmin', 'ROLE_ADMIN')
            ->andWhere('c.id like :cohortId')
            ->setParameter('cohortId', $cohortId)
            ;
        return $queryBuilder->getQuery()->getResult();
    }
    
    /**
     * Récupération des intervenants liés à l'application
     *
     * @param integer $applicationId
     * @return array
     */
    public function getOperatorsForApplication(int $applicationId): array
    {
        $qb = $this->createQueryBuilder('up')
            ->select('DISTINCT up')
            ->leftJoin('up.activityUserProfiles', 'activityUserProfiles')
            ->leftJoin('activityUserProfiles.activity', 'activity')
            ->leftJoin('activity.application', 'a')
            ->leftJoin('activity.tracker', 'tracker')
            ->leftJoin('a.applicationStatus', 's')

            ->andWhere('a.id = :applicationId')
            ->andWhere('up.role = :operatorRole')
            ->setParameter('applicationId', $applicationId)
            ->setParameter('operatorRole', 'ROLE_OPERATOR')
            ->andWhere('up.isArchived = :isArchived')
            ->setParameter('isArchived', false)
            ;
            
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->andX('s.id = :evaluationStatus', 'tracker.id = :evaluationTracker'),
                    $qb->expr()->andX('s.id = :instructionStatus', 'tracker.id = :instructionTracker'),
                    $qb->expr()->andX('s.id IN (:provisionStatuses)', 'tracker.id = :provisionTracker')
                )
            )
            ->setParameter('applicationId', $applicationId)
            ->setParameter('evaluationStatus', ApplicationStatusesType::UNDER_REVIEW)
            ->setParameter('evaluationTracker', TrackerType::EVALUATION_ASSIGNMENT)
            ->setParameter('instructionStatus', ApplicationStatusesType::INSTRUCTION)
            ->setParameter('instructionTracker', TrackerType::INSTRUCTION_ASSIGNMENT)
            ->setParameter('provisionStatuses', [
                ApplicationStatusesType::DATA_ACCESSIBLE,
                ApplicationStatusesType::DATA_TRANSMITTED,
            ])
            ->setParameter('provisionTracker', TrackerType::PROVISION_ASSIGNMENT);

        return $qb->getQuery()->getResult();
    }


    /**
     * Récupération des prolfils actifs d'un utilisateur
     *
     * @param integer $userId
     * @return array
     */
    public function getActiveProfiles(int $userId): array {
         $queryBuilder = $this->createQueryBuilder('up')
            ->leftJoin('up.user', 'u')
            ->where('up.isArchived = :isArchived')
            ->setParameter('isArchived', false)
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ;
        return $queryBuilder->getQuery()->getResult();
    }
    
    /**
     * Method hasActiveProfileInActiveCohort
     * @return bool
     */
    public function hasActiveProfileInActiveCohort(int $userId, string $role): bool {
         $queryBuilder = $this->createQueryBuilder('up')
            ->select('COUNT(up.id)')
            ->leftJoin('up.user', 'u')
            ->leftJoin('up.cohort', 'cohort')
            ->where('up.isArchived = false')
            ->andWhere('cohort.isArchived = false')
            ->andWhere('up.role = :role_admin')
            ->setParameter('role_admin', $role)
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ;
        return (int) $queryBuilder->getQuery()->getSingleScalarResult() > 0;
    }
}
