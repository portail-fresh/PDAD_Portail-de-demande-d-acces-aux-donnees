<?php

namespace App\Repository;

use App\Entity\ApplicationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApplicationStatus>
 */
class ApplicationStatusRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApplicationStatus::class);
    }

    /**
     * Récupère une liste des status
     */
     public function getStatusList(string $locale): array {
         // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('s.id as id')
            ->addSelect('s.statusKey as statusKey')
            ->addSelect('s.colorCode as colorCode');

         if ($locale === 'en') {
             $queryBuilder->addSelect('s.nameEn as name');
         } else {
             $queryBuilder->addSelect('s.name as name');
         }

        // retourne les résultats
        return $queryBuilder->getQuery()->getArrayResult();

    }
}
