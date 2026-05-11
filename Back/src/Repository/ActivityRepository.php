<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Tracker;
use App\Entity\Activity;
use App\Entity\Application;
use App\Entity\UserProfile;
use App\DBAL\Types\TrackerType;
use App\Service\DocumentService;
use App\Service\PaginationService;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    private DocumentService $documentService;
    private PaginationService $paginationService;
    public function __construct(ManagerRegistry $registry, DocumentService $documentService, PaginationService $paginationService)
    {
        parent::__construct($registry, Activity::class);
        $this->documentService = $documentService;
        $this->paginationService = $paginationService;
    }


    /**
     * Récupère une liste paginée des activités selon le type de tracker (évaluation, complément)
     *
     * @param array $parameters Paramètres pour la requête (page, itemsPerPage, tri, recherche, type)
     * @return array Résultat de la requête sous forme de tableau d'objets Activity
     */
    public function getEvaluationList(array $parameters): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $applicationId = $parameters['id'] ? intval($parameters['id']) : null;
        $trackerType    = $parameters['type'] ?? null;


        // Définir si on doit gérer isFavorable (uniquement pour 'evaluation')
        $includeIsFavorable = ($trackerType === 'evaluation');

        // Requête principale avec jointures
        $queryBuilder = $this->createQueryBuilder('a');

        $queryBuilder
            ->leftJoin('a.tracker', 't')
            ->leftJoin('a.application', 'app')
            ->leftJoin('a.activityDetails', 'ad')
            ->leftJoin('ad.document', 'd')
            ->leftJoin('a.createdBy', 'userProfile')
            ->leftJoin('userProfile.user', 'u')
            ->andWhere('t.id = :id')
            ->andWhere('app.id = :applicationId')
            ->setParameter('applicationId', $applicationId)
            ->setParameter('id', constant(TrackerType::class . '::' . $trackerType))
            ->select('a', 'userProfile', 'ad', 'u', 'd');

        // Recherche par différents paramètres
        foreach ($search as $field => $value) {
            if (!in_array($field, ['createdByIds', 'note', 'isFavorable', 'dateFrom', 'dateTo', 'documentName'])) {
                throw new \InvalidArgumentException(sprintf('Le champ "%s" n\'est pas autorisé dans la recherche.', $field));
            }

            // Filtre par créateur (ID utilisateur)
            if ($field === 'createdByIds' && !empty($value)) {
                // Gérer à la fois un ID unique ou un tableau d'IDs
                $ids = array_values(json_decode($value, true));

                $queryBuilder
                    ->andWhere('u.id IN (:createdByIds)')
                    ->setParameter('createdByIds', ($ids));
            }

            // Filtre par note (recherche textuelle)
            if ($field === 'note' && !empty($value)) {
                $noteValue = trim(mb_strtolower($value));
                $queryBuilder
                    ->leftJoin('a.activityDetails', 'ad_note', 'WITH', 'ad_note.propertyKey = :noteKey')
                    ->andWhere('LOWER(ad_note.propertyValue) LIKE :noteValue')
                    ->setParameter('noteKey', 'note')
                    ->setParameter('noteValue', '%' . $noteValue . '%');
            }

            // Filtre par statut favorable/défavorable
            if ($field === 'is_favorable' && !empty($value)) {
                $queryBuilder
                    ->leftJoin('a.activityDetails', 'ad_favorable', 'WITH', 'ad_favorable.propertyKey = :favorableKey')
                    ->andWhere('ad_favorable.propertyValue LIKE :favorableValue')
                    ->setParameter('favorableKey', 'is_favorable')
                    ->setParameter('favorableValue', $value);
            }
            // Filtre isFavorable : ne gérer que si on inclut ce champ
            if ($field === 'isFavorable' && $includeIsFavorable && !empty($value)) {
                $queryBuilder
                    ->leftJoin('a.activityDetails', 'ad_favorable', 'WITH', 'ad_favorable.propertyKey = :favorableKey')
                    ->andWhere('ad_favorable.propertyValue LIKE :favorableValue')
                    ->setParameter('favorableKey', 'is_favorable')
                    ->setParameter('favorableValue', $value);
            }
            // Filtre par date de création (à partir de)
            if ($field === 'dateFrom' && !empty($value)) {
                $dateFrom = new \DateTime($value);
                $queryBuilder
                    ->andWhere('a.createdAt >= :dateFrom')
                    ->setParameter('dateFrom', $dateFrom);
            }

            // Filtre par date de création (jusqu'à)
            if ($field === 'dateTo' && !empty($value)) {
                $dateTo = new \DateTime($value);
                $dateTo->setTime(23, 59, 59); // Fin de journée
                $queryBuilder
                    ->andWhere('a.createdAt <= :dateTo')
                    ->setParameter('dateTo', $dateTo);
            }

            // Filtre par nom de document
            if ($field === 'documentName' && !empty($value)) {
                $documentName = trim(mb_strtolower($value));
                $queryBuilder
                    ->leftJoin('a.activityDetails', 'ad_doc', 'WITH', 'ad_doc.propertyKey = :docKey')
                    ->leftJoin('ad_doc.document', 'd_search')
                    ->andWhere('LOWER(d_search.filename) LIKE :documentName')
                    ->setParameter('docKey', 'document')
                    ->setParameter('documentName', '%' . $documentName . '%');
            }
        }

        // Tri
        if ($orderBy && $direction) {
            switch ($orderBy) {
                case 'createdAt':
                case 'updatedAt':
                    $queryBuilder->orderBy('a.' . $orderBy, $direction);
                    break;

                case 'fullName':
                    $queryBuilder->addSelect("CONCAT(u.firstname, ' ', u.lastname) AS HIDDEN fullNameSort")
                        ->orderBy('fullNameSort', $direction);
                    break;

                case 'note':
                    $queryBuilder
                        ->leftJoin('a.activityDetails', 'ad_sort_note', 'WITH', 'ad_sort_note.propertyKey = :noteSortKey')
                        ->addOrderBy('ad_sort_note.propertyValue', $direction)
                        ->setParameter('noteSortKey', 'note');
                    break;

                default:
                    throw new \InvalidArgumentException("Champ de tri non valide : $orderBy");
            }
        }

        $results = $queryBuilder->getQuery()->getArrayResult();
        
        $formatted = [];

        foreach ($results as $row) {
            $id = $row['id'] ?? null;
            if ($id === null) {
                continue;
            }

            // Initialiser l'entrée si elle n'existe pas
            if (!isset($formatted[$id])) {
                $formatted[$id] = [
                    'id' => $id,
                    'createdAt' => $row['createdAt'],
                    'updatedAt' => $row['updatedAt'] ?? null,
                    'createdBy' => [
                        'id' => $row['createdBy']['user']['id'] ?? null,
                        'fullName' => trim(($row['createdBy']['user']['firstname'] ?? '') . ' ' . ($row['createdBy']['user']['lastname'] ?? '')),
                    ],
                    'note' => null,
                ];
                if ($includeIsFavorable) {
                    $formatted[$id]['isFavorable'] = null;
                    $formatted[$id]['document'] = null;
                }
            }

            // Traitement des activityDetails
            if (!empty($row['activityDetails'])) {
                foreach ($row['activityDetails'] as $detail) {
                    if ($detail['propertyKey'] === 'note') {
                        $formatted[$id]['note'] = $detail['propertyValue'] ?? null;
                    }
                    // isFavorable uniquement si type evaluation
                    elseif ($includeIsFavorable && $detail['propertyKey'] === 'is_favorable') {
                        $formatted[$id]['isFavorable'] = $detail['propertyValue'] ?? null;
                    } elseif ($detail['propertyKey'] === 'is_favorable') {
                        $formatted[$id]['isFavorable'] = $detail['propertyValue'] ?? null;
                    } elseif ($detail['propertyKey'] === 'document' && !empty($detail['document'])) {
                        $context = $detail['document']['context'];
                        $filePath = $this->documentService->getDocumentPath($context, $detail['document']['filename']);

                        $formatted[$id]['document'] = [
                            'id' => $detail['document']['id'],
                            'fileName' => $detail['document']['filename'],
                            'originFileName' => $detail['document']['originFileName'],
                            'filePath' => $filePath,
                        ];
                    }
                }
            }
        }

        // Formatage des dates
        foreach ($formatted as &$item) {
            if (isset($item['createdAt']) && $item['createdAt'] instanceof \DateTimeInterface) {
                $item['createdAt'] = $item['createdAt']->format(\DateTime::ATOM);
            }

            if (isset($item['updatedAt']) && $item['updatedAt'] instanceof \DateTimeInterface) {
                $item['updatedAt'] = $item['updatedAt']->format(\DateTime::ATOM);
            }
        }

        // Conversion en tableau indexé
        $formattedArray = array_values($formatted);

        // Pagination si demandée
        if ($page && $itemsPerPage) {
            $formattedArray = $this->paginationService->paginateArray($formattedArray, $page, $itemsPerPage);
        }

        return $formattedArray;
    }

    /**
     * Cette méthode permet de retrouver une activité de type "assignement" (tracker)
     * * dans laquelle un utilisateur est présent dans la liste des personnes affectées (affectedTo).
     * @param Tracker $tracker
     * @param Application $application
     * @return Activity|null
     */
    public function findAssignmentActivityByUserAndTrackerAndApp(UserProfile $userProfile, Tracker $tracker, Application $application): ?Activity
    {
        return $this->createQueryBuilder('activity')
            ->leftJoin('activity.activityUserProfiles', 'activityUserProfile')
            ->leftJoin('activityUserProfile.affectedTo', 'userProfile')
            ->where('activityUserProfile.affectedTo = :userProfile')
            ->andWhere('activity.tracker = :tracker')
            ->andWhere('activity.application = :application')
            ->setParameter('userProfile', $userProfile)
            ->setParameter('tracker', $tracker)
            ->setParameter('application', $application)
            ->orderBy('activity.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
