<?php

namespace App\Repository;

use App\Entity\Institution;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Institution>
 */
class InstitutionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Institution::class);
    }

     /**
     * Récupère une liste des statuts
     */
     public function getInstitutionsList(): array {
         // Créer le QueryBuilder pour récupérer les données
        $queryBuilder = $this->createQueryBuilder('institution')
            ->select('institution.reference as id')
            ->addSelect('institution.name as name');

        // retourner le résultat
        return $queryBuilder->getQuery()->getArrayResult();

    }

}
