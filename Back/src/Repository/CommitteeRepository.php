<?php

namespace App\Repository;

use App\Entity\Committee;
use App\Enum\UserRoleEnum;
use App\Service\PaginationService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Committee>
 */
class CommitteeRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,

    ) {
        parent::__construct($registry, Committee::class);
    }

    /**
     * Récupère une liste paginée de comités en fonction des paramètres spécifiés.
     */
    public function getCommitteeList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $cohortId = $parameters['cohortId'];

        $queryBuilder = $this->createQueryBuilder('c')
            ->leftJoin('c.committeeUserProfiles', 'cup')
            ->leftJoin('cup.userProfile', 'up')
            ->leftJoin('up.user', 'u')
            ->leftJoin('c.cohort', 'coh')
            ->addSelect('partial c.{id, name, description, createdAt, updatedAt, isArchived}')
            ->addSelect('partial up.{id, role}')
            ->addSelect('partial u.{id, email, firstname, lastname}')
            ->addSelect('partial cup.{id}')
            ->where('c.isArchived IS NULL OR c.isArchived = :isArchived')
            ->andWhere('coh.id = :cohortId')
            ->setParameter('cohortId', $cohortId)
            ->setParameter('isArchived', false);

        // Tri
        if ($orderBy && $direction) {
            $queryBuilder->orderBy('c.' . $orderBy, $direction);
        }

        // Filtres dynamiques
        foreach ($search as $field => $value) {
            if (!in_array($field, ['name', 'description', 'userIds'], true)) {
                throw new \InvalidArgumentException(sprintf('Le champ "%s" n\'est pas autorisé dans la recherche.', $field));
            }

            if ($field === 'userIds') {
                $ids = is_string($value) ? json_decode($value, true) : $value;
                if (is_array($ids) && !empty($ids)) {
                    $queryBuilder->andWhere('u.id IN (:userIds)')
                        ->setParameter('userIds', $ids);
                }
            }

            if (in_array($field, ['name', 'description'], true) && $value !== '') {
                $param = ':' . $field;
                $queryBuilder->andWhere("LOWER(c.$field) LIKE $param")
                    ->setParameter($field, '%' . mb_strtolower(trim($value)) . '%');
            }
        }

        $results = $queryBuilder->getQuery()->getArrayResult();

        // Formatage des résultats
        foreach ($results as &$committee) {
            $committee['users'] = [];

            foreach ($committee['committeeUserProfiles'] ?? [] as $cup) {
                $userProfile = $cup['userProfile'] ?? null;
                $user = $userProfile['user'] ?? null;
                if ($user && $userProfile['role'] == UserRoleEnum::ROLE_OPERATOR) {
                    $committee['users'][] = $user;
                }
            }

            // Nettoyage si nécessaire
            unset($committee['committeeUserProfiles']);

            foreach (['createdAt', 'updatedAt'] as $dateField) {
                if (isset($committee[$dateField]) && $committee[$dateField] instanceof \DateTimeInterface) {
                    $committee[$dateField] = $committee[$dateField]->format(\DateTime::ATOM);
                }
            }
        }

        return ($page && $itemsPerPage)
            ? $this->paginationService->paginateArray($results, $page, $itemsPerPage)
            : $results;
    }



    /**
     * Récupère une liste des comités
     */
    public function getAllCommittee(?string $cohortId): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('s.id', 's.name')
            ->where('s.isArchived IS NULL OR s.isArchived = :isArchived')
            ->setParameter('isArchived', false);

        if ($cohortId) {
            $queryBuilder->leftJoin('s.cohort', 'cohort')
                ->andWhere('cohort.id = :cohortId')
                ->setParameter('cohortId', $cohortId);
        }

        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Récupère les noms des committés pour une liste d'IDs donnés.
     *
     * @param array $ids Liste des IDs des commités
     * @return array Tableau contenant les noms des commités
     */
    public function getCommitiesByIds(array $ids): array
    {
        if (empty($ids)) {
            return []; // Retourner un tableau vide si aucun ID n'est fourni
        }

        // Construire la requête pour récupérer les commités par leurs IDs
        $queryBuilder = $this->createQueryBuilder('c')
            ->select('c.id, c.name') // Sélectionner l'ID et nom du commité
            ->where('c.id IN (:ids)')
            ->setParameter('ids', $ids);

        // Retourner les objets comités contenant id et name
        return $queryBuilder->getQuery()->getArrayResult();
    }
}
