<?php

namespace App\Repository;

use App\Entity\AffiliatedStructureUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliatedStructureUser>
 */
class AffiliatedStructureUserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AffiliatedStructureUser::class);
    }

}
