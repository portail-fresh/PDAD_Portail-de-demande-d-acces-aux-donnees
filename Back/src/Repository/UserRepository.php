<?php

namespace App\Repository;

use App\Entity\User;
use App\DBAL\Types\UserRoleType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use App\Service\PaginationService;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,
    ) {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }


    /**
     * Récupère les administrateurs liés aux cohortes spécifiées.
     */
    public function getAdministratorsByCohortIds(array $cohortIds): array
    {
        $users = $this->createQueryBuilder('u')
            ->join('u.cohorts', 'c')
            ->join('u.administrator', 'a')
            ->where('c.id IN (:cohortIds)')
            ->setParameter('cohortIds', $cohortIds)
            ->getQuery()
            ->getResult();

        // Filtrer en PHP les utilisateurs avec le rôle ROLE_ADMIN
        $adminUsers = [];

        foreach ($users as $user) {
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                $adminUsers[] = [
                    'id' => $user->getAdministrator()?->getId(),
                    'firstname' => $user->getFirstname(),
                    'lastname' => $user->getLastname(),
                    'email' => $user->getEmail(),
                ];
            }
        }

        return $adminUsers;
    }

    /**
     * Récupère les administrateurs liés aux cohortes spécifiées.
     */
    public function findByEmailTemporaryEmail($email, $id)
    {
        $qb = $this->createQueryBuilder('u')
            ->where('u.email = :email OR u.temporaryEmail = :email')
            ->andWhere('u.id != :currentUserId')
            ->setParameter('email', $email)
            ->setParameter('currentUserId', $id);

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Récupère les utilisateurs ayant un rôle spécifique (contenu dans le champ JSON 'roles'),
     * avec possibilité de filtrer, trier et paginer, et d'inclure leurs cohorts via UserProfile.
     */
    public function getUsersByRole(array $parameters): array
    {
        $role = $parameters['role'];
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'];
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];

        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.userProfiles', 'p')
            ->leftJoin('p.cohort', 'c')
            ->addSelect('p', 'c')
            ->where('JSON_CONTAINS(u.roles, :role) = 1')
            ->andWhere('u.isArchived IS NULL OR u.isArchived = false') // on exclut les utilisateurs archivés
            ->setParameter('role', json_encode($role));

        // Exclure le(s) SUPERADMIN(s) quand on recherche des ADMIN
        if ($role->value === 'ROLE_ADMIN') {
            $qb->andWhere('JSON_CONTAINS(u.roles, :superAdmin) = 0')
            ->setParameter('superAdmin', json_encode('ROLE_SUPERADMIN'));
        }
        // Tri de la liste selon critère donné relatif au utilisateur
        $allowedOrderFields = ['createdAt', 'email', 'firstname', 'lastname'];
        if (in_array($orderBy, $allowedOrderFields, true)) {
            $orderByField = match ($orderBy) {
                'firstname' => 'u.firstname',
                'lastname' => 'u.lastname',
                'email' => 'u.email',
                default => 'u.createdAt',
            };

            $qb->orderBy($orderByField, $direction);
        }

        // Filtres
        $dbFilterIds = [];
        foreach ($search as $field => $value) {
            // Filtrage par nom complet, email
            if (in_array($field, ['firstname', 'lastname', 'email'], true) && $value !== '') {
                $paramName = $field;
                $searchValue = trim(mb_strtolower($value));
                $qb->andWhere(
                    $qb->expr()->like("LOWER(u.$field)", ":$paramName")
                );
                $qb->setParameter($paramName, "%$searchValue%");
            }
            if ($field === 'dbIds') {
                $ids = json_decode($value, true);
                if (is_array($ids)) {
                    $dbFilterIds = $ids;
                }
            }
        }

        // Exécution avec pagination via le service
        $results = $this->paginationService->paginateQueryWithPaginator($qb, $page, $itemsPerPage);

        // Formatage des utilisateurs
        $users  = $results['data'];
        $output = [];

        if (!empty($dbFilterIds)) {
            $users = array_filter($users, function ($user) use ($dbFilterIds, $role) {

                foreach ($user->getUserProfiles() as $profile) {
                    //  Vérifie le rôle + cohorte non null
                    if ($profile->getRole() === $role && $profile->getCohort() && !$profile->isArchived()) {

                        //  Sinon, vérifie si une des cohortDatabases correspond
                        foreach ($profile->getCohort()->getCohortDatabases() as $cd) {
                            if (in_array($cd->getId(), $dbFilterIds, true)) {
                                return true;
                            }
                        }
                    }
                }

                return false; // aucun profile valide trouvé
            });
        }

        foreach ($users as $user) {
            $cohorts = [];

            foreach ($user->getUserProfiles() as $profile) {
                if ($profile->getRole() == $role && $profile->getCohort() && !$profile->isArchived()) {
                    $cohort = $profile->getCohort();
                    $cohorts[] = [
                        'id' => $cohort->getId(),
                        'name' => $cohort->getName(),
                    ];
                }
            }

            $output[] = [
                'id' => $user->getId(),
                'firstname' => $user->getFirstname(),
                'lastname' => $user->getLastname(),
                'email' => $user->getEmail(),
                'isArchived' => $user->isArchived(),
                'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
                'updatedAt' => $user->getUpdatedAt()?->format('Y-m-d H:i:s'),
                'cohorts' => $cohorts,
            ];
        }

        // Remplacement des données avec structure formatée
        $results['data'] = $output;

        return $results;
    }
    
    /**
     * Cette fonction permet la récupération de liste utilisateurs par rôle version compacte des utilisateurs
     * @param string $role
     * @return array
     */
    public function getUsersByRoleCompactList(string $role): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('u')
            ->select('u.id', 'u.firstname', 'u.lastname')
            ->where('u.isArchived IS NULL OR u.isArchived = false')
            ->andWhere('JSON_CONTAINS(u.roles, :role) = 1')
            ->setParameter('role', json_encode($role))
            ->orderBy('u.firstname', 'ASC'); // Tri alphabétique par firstname


        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }
    
    /**
     * Cette fonction permet la récupération des utilisateurs version compacte
     *
     * @return array
     */
    public function getAllUsersCompactList(): array
    {
        // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('u')
            ->select('u.id', 'u.firstname', 'u.lastname')
            ->where('u.isArchived IS NULL OR u.isArchived = false')
            ->orderBy('u.firstname', 'ASC'); // Tri alphabétique par firstname


        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();
    }

    /**
     * Cette fonction permet la récupération des utilisateurs
     */
    public function getUsers(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];

        $dbFilterIds = $search['dbFilterIds'] ?? [];

        $qb = $this->createQueryBuilder('u')
            ->leftJoin('u.userProfiles', 'p', 'WITH', 'p.isArchived = 0 OR p.isArchived IS NULL')
            ->leftJoin('p.cohort', 'c')
            ->addSelect('p', 'c')
            ->where('u.isArchived IS NULL OR u.isArchived = false');

        if (!empty($dbFilterIds)) {
            $qb->innerJoin('c.cohortDatabases', 'cd')
            ->andWhere('cd.id IN (:dbFilterIds)')
            ->setParameter('dbFilterIds', $dbFilterIds);
        }
        // Exclure le(s) SUPERADMIN(s) 
        $qb->andWhere('JSON_CONTAINS(u.roles, :superAdmin) = 0')
        ->setParameter('superAdmin', json_encode('ROLE_SUPERADMIN'));
        
        $allowedOrderFields = ['createdAt', 'email', 'firstname', 'lastname'];
        if (in_array($orderBy, $allowedOrderFields, true)) {
            $orderByField = match ($orderBy) {
                'firstname' => 'u.firstname',
                'lastname'  => 'u.lastname',
                'email'     => 'u.email',
                default     => 'u.createdAt',
            };
            $qb->orderBy($orderByField, $direction);
        }

        foreach ($search as $field => $value) {
            if (in_array($field, ['firstname', 'lastname', 'email'], true) && $value !== '') {
                $qb->andWhere("LOWER(u.$field) LIKE :$field")
                ->setParameter($field, '%' . strtolower(trim($value)) . '%');
            }
            if ($field === 'cohortId' && !empty($value)) {
                $ids = array_map('intval', json_decode($value, true));
                $qb->andWhere('c.id IN (:cohortIds)')
                ->setParameter('cohortIds', $ids);
            }
            if ($field === 'role' && !empty($value)) {
                $qb->andWhere('p.role = :role')
                ->setParameter('role', $value);
            }
        }

        $results = $this->paginationService->paginateQueryWithPaginator($qb, $page, $itemsPerPage);
        $users = $results['data'];

        $output = array_map(fn($user) => $this->formatUserData($user), $users);
        $results['data'] = $output;

        return $results;
    }

    /**
     * Formate un utilisateur avec ses cohortes et rôles
     */
    private function formatUserData(User $user): array
    {
        $cohorts = [];

        foreach ($user->getUserProfiles() as $profile) {
            if ($profile->isArchived() || !$profile->getCohort()) {
                continue;
            }

            $cohort = $profile->getCohort();
            $cohortId = $cohort->getId();

            if (!isset($cohorts[$cohortId])) {
                $cohorts[$cohortId] = [
                    'id'    => $cohort->getId(),
                    'name'  => $cohort->getName(),
                    'roles' => [],
                ];
            }

            if (!in_array($profile->getRole()->value, array_column($cohorts[$cohortId]['roles'], 'code'), true)) {
                $cohorts[$cohortId]['roles'][] = [
                    'code'  => $profile->getRole()->value,
                    'label' => UserRoleType::getArrayChoices()[$profile->getRole()->value] ?? $profile->getRole()->value,
                ];
            }
        }

        return [
            'id'         => $user->getId(),
            'firstname'  => $user->getFirstname(),
            'lastname'   => $user->getLastname(),
            'email'      => $user->getEmail(),
            'roles'      => $user->getRoles(),
            'isArchived' => $user->isArchived(),
            'createdAt'  => $user->getCreatedAt()?->format('d/m/Y H:i'),
            'updatedAt'  => $user->getUpdatedAt()?->format('d/m/Y H:i'),
            'cohorts'    => array_values($cohorts),
        ];
    }


 }
