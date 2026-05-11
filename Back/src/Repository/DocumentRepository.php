<?php

namespace App\Repository;

use App\Entity\Document;
use App\DBAL\Types\TrackerType;
use App\Service\DocumentService;
use App\Service\PaginationService;
use App\Repository\MessageRepository;
use App\DBAL\Types\DocumentContextType;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Document>
 */
class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService $paginationService,
        private DocumentService $documentService,

    )
    {
        parent::__construct($registry, Document::class);
    }

    /**
     * Cette fonction permet la récupération des documents
     * @param array $parameters
     * @return array
     */
    public function getDocuments(array $parameters, bool $withExt = false): array
    {
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $documentSpaceType = $parameters['documentSpaceType'];
        $applicationId = intval($parameters['applicationId']);
        $cohortId = intval($parameters['cohortId']);
        $queryBuilder = $this->createQueryBuilder('document')
            ->leftJoin('document.typeDocuments', 'dt')
            ->leftJoin('document.publication', 'publication')
            ->leftJoin('document.message', 'message')
            ->leftJoin('document.cohort', 'cohort')
            ->select('partial document.{id, createdAt, filename, context, description, originFileName}')
            ->addSelect('partial dt.{id, label}')
            ->addSelect('partial message.{id}')
            ->addSelect('partial publication.{id}')
            ->addSelect('partial cohort.{id}');

        if ($documentSpaceType === 'cohortDocuments') {
            $queryBuilder
                ->where('document.cohort = :cohortId')
                ->setParameter('cohortId', $cohortId)
                ->andWhere('document.context != :context')
                ->setParameter('context', 'cohort');
        } elseif ($documentSpaceType === 'applicationDocuments') {

        $isAdminOrSuperAdmin = $parameters['isAdmin'] || $parameters['isSuperAdmin'];

            $queryBuilder
            ->leftJoin('document.activityDetails', 'activityDetails')
            ->leftJoin('activityDetails.activity', 'activity')
            ->leftJoin('activity.application', 'appFromActivity')
            ->leftJoin('publication.application', 'appFromPublication')
            ->leftJoin('message.application', 'appFromMessage')
            ->leftJoin('activity.tracker', 'trc');
            $expr = $queryBuilder->expr();
            $orX = $expr->orX();
            // Documents via activity : uploadé lors de la prise de décision
            $orX->add(
                $expr->andX(
                    'appFromActivity.id = :applicationId',
                    'trc.id = :decisionTrackerId',
                    'document.context LIKE :decisionContext'
                )
            );
            // Documents via publication : uploadé dans ajout publication (lié au formulaire de la demande)
            $orX->add(
                $expr->andX(
                    'appFromPublication.id = :applicationId',
                    'document.context LIKE :publicationContext'
                )
            );
            // Documents via message : uploadé lors de l'envoie d'un message 
            $orX->add(
                $expr->andX(
                    'appFromMessage.id = :applicationId',
                    'document.context LIKE :messageContext'
                )
            );
            // Documents via activity :  uploadé dans l espace documentaire seulement pour Admin et superAdmin
            if($isAdminOrSuperAdmin) {
                $orX->add(
                    $expr->andX(
                        'appFromActivity.id = :applicationId',
                            'trc.id = :trackerId',
                            'document.context LIKE :activityContext',
                    )
                );
            }

            $queryBuilder->where($orX)
            ->setParameter('applicationId', $applicationId)
            ->setParameter('decisionTrackerId', TrackerType::DECISION)
            ->setParameter('decisionContext', 'decision')
            ->setParameter('publicationContext', 'publication')
            ->setParameter('messageContext', 'message');
            ;
            if($isAdminOrSuperAdmin) {
                $queryBuilder
                ->setParameter('trackerId', TrackerType::UPLOAD_DOCUMENT)
                ->setParameter('activityContext', 'application_document_space');
            }
        }

        // Tri
        if ($orderBy && $direction) {
            if($orderBy === 'documentTypes') {
                // Tri par nom de type de document
                $queryBuilder->orderBy('dt.label', $direction);

            } else {
                $queryBuilder->orderBy('document.' . $orderBy, $direction);
            }
        }


        // Filtres
        foreach ($search as $field => $value) {
            $allowedFields = ['documentTypeIds', 'filename', 'description', 'createdAt'];

            if (!in_array($field, $allowedFields, true)) {
                throw new \InvalidArgumentException(sprintf('Le champ avec nom %s" n\'est pas autorisé dans la recherche.', $field));
            }
            // Filtre par Identifiant(s) de type(s) de documents
            if ($field === 'documentTypeIds') {
                $documentTypeIds = json_decode($value, true);
                if (is_array($documentTypeIds)) {
                    $orX = $queryBuilder->expr()->orX();

                    foreach ($documentTypeIds as $index => $documentTypeId) {
                        $paramName = 'documentTypeId_' . $index;
                        $orX->add(":$paramName MEMBER OF document.typeDocuments");
                        $queryBuilder->setParameter($paramName, $documentTypeId);
                    }

                    $queryBuilder->andWhere($orX);
                }

            }

            // Filtre par titre du document
            if ($field === 'filename'  && $value !== '') {
                $paramName = 'filename';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(document.filename)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }

            // Filtre par description du document
            if ($field === 'description'  && $value !== '') {
                $paramName = 'description';
                $nameValue = trim(mb_strtolower($value));
                $queryBuilder->andWhere(
                    $queryBuilder->expr()->like('LOWER(document.description)', ':' . $paramName)
                );
                $queryBuilder->setParameter($paramName, '%' . $nameValue . '%');
            }
            // Filtre par date de création exacte
            if ($field === 'createdAt' && $value !== '') {
                $dateStart = $value . ' 00:00:00';
                $dateEnd = $value . ' 23:59:59';

                $queryBuilder
                    ->andWhere('document.createdAt BETWEEN :dateStart AND :dateEnd')
                    ->setParameter('dateStart', $dateStart)
                    ->setParameter('dateEnd', $dateEnd);
            }


        }
        $results = $queryBuilder->getQuery()->getArrayResult();

        $flattenedResults = array_map(function ($item) use ($documentSpaceType, $withExt) {
        $documentTypes = [];

            $documentTypes = [];

            if (isset($item['typeDocuments']) && is_array($item['typeDocuments'])) {
                foreach ($item['typeDocuments'] as $type) {
                    // Chaque $type est un tableau avec 'id' et 'name'
                    $documentTypes[] = [
                        'id' => $type['id'] ?? null,
                        'name' => $type['label'] ?? null,
                    ];
                }
            }
            $context = $documentSpaceType === 'cohortDocuments' ? DocumentContextType::COHORT_DOCUMENT_SPACE : $item['context'];
            $filePath = $this->documentService->getDocumentPath($context, $item['filename'],$withExt);
            // document data
            return [
                'id' => $item['id'],
                'context' => $item['context'],
                'filename' => $item['filename'],
                'filePath' => $filePath,
                'originFileName' => $item['originFileName'],
                'description' => $item['description'],
                'createdAt' => isset($item['createdAt'])
                    ? ($item['createdAt'])->format(\DateTime::ATOM)
                    : null,
                'documentTypes' => $documentTypes

            ];
        }, $results);

        if ($page && $itemsPerPage) { // Si la pagination est demandée
            $flattenedResults = $this->paginationService->paginateArray($flattenedResults, $page, $itemsPerPage);
        }

        return $flattenedResults;

    }

    /**
     * Cette fonction permet la récupération un document apartir du filename
     * @param string $filename
     * @return ?Document
     */
    public function getDocumentByName(string $filename): ?Document
    {
        $queryBuilder = $this->createQueryBuilder('d')
            ->where('d.filename LIKE :name')
            ->setParameter('name', $filename . '.%')
            ->getQuery();
            
        return $queryBuilder->getOneOrNullResult();
    }
}
