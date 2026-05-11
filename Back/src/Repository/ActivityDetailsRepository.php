<?php

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\ActivityDetails;
use App\Entity\User;
use App\Entity\UserProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActivityDetails>
 */
class ActivityDetailsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivityDetails::class);
    }


    /**
     * Cette méthode permet de retrouver le détail d'une activité de type "évaluation"
     * * (ActivityDetail) qui est liée à une activité de type "assignement" donnée.
     * @param Activity $assignment
     * @return ActivityDetails|null
     */
    public function findEvaluationDetailLinkedToAssignment(Activity $assignment, UserProfile $userProfile): ?ActivityDetails
    {
        return $this->createQueryBuilder('activityDetail')
            ->join('activityDetail.activity', 'activity')
            ->where('activityDetail.propertyKey = :key')
            ->andWhere('activityDetail.propertyValue = :assignmentId')
            ->andWhere('activity.createdBy = :userProfile')
            ->andWhere('activity.application = :application')
            ->setParameter('key', 'assignment')
            ->setParameter('assignmentId', $assignment->getId())
            ->setParameter('userProfile', $userProfile)
            ->setParameter('application', $assignment->getApplication())
            ->getQuery()
            ->getOneOrNullResult();
    }

}
