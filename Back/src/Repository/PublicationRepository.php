<?php

namespace App\Repository;

use App\Entity\Publication;
use App\Entity\Application;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Publication>
 */
class PublicationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Publication::class);
    }
        
    /**
     * Cette fonction permet de récupérer les demandes par type
     * @return array
     */
    public function findByApplicationAndType(Application $application, int $typeId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.application = :application')
            ->andWhere('p.type = :typeId')
            ->setParameter('application', $application)
            ->setParameter('typeId', $typeId)
            ->getQuery()
            ->getResult();
    }

    /**
     * Cette fonction permet de retourner les publications liés à une application qui présentent des réponses
     *
     * @param integer $applicationId
     * @return array
     */
    public function getResponsePublicationsByApplication(int $applicationId): array
    {
        return $this->createQueryBuilder('p')
             ->leftJoin('p.application', 'app')
            ->leftJoin('p.type', 'ty')
            ->andWhere('app.id = :applicationId')
            ->andWhere('ty.type = :responseType')

            ->setParameter('applicationId', $applicationId)
            ->setParameter('responseType', 'response')
            ->getQuery()
            ->getResult();
    }
}
