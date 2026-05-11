<?php

namespace App\Repository;

use App\Entity\Message;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Service\DocumentService;
use App\DBAL\Types\DocumentContextType;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    private DocumentService $documentService;
    public function __construct(ManagerRegistry $registry, DocumentService $documentService)
    {
        parent::__construct($registry, Message::class,);
        $this->documentService = $documentService;
    }

    /**
     * Operation pour récuperer la liste des messages d'une demande
     * @return array
     */
    public function getMessageList(int $applicationId, ?\DateTimeImmutable $since): array
    {
        $qb = $this->createQueryBuilder('m')
            ->select(
                'm.id',
                'u.firstname',
                'u.lastname',
                'm.createdAt',
                'm.content',
                'd.id AS documentId',
                'd.filename',
                'd.originFileName'
            )
            ->leftJoin('m.sender', 'u')
            ->leftJoin('m.application', 'app')
            ->leftJoin('m.documents', 'd')
            ->where('app.id = :applicationId')
            ->setParameter('applicationId', $applicationId);


        if ($since) {
            $qb->andWhere('m.createdAt > :since')
                ->setParameter('since', $since);
        }

        $qb->OrderBy('m.createdAt', 'desc');
        // Récupérer les résultats
        $rows = $qb->getQuery()->getArrayResult();

        // Regroupement des documents par message
        $messages = [];
        foreach ($rows as $row) {
            $messageId = $row['id'];

            if (!isset($messages[$messageId])) {
                $messages[$messageId] = [
                    'id' => $messageId,
                    'firstname' => $row['firstname'],
                    'lastname' => $row['lastname'],
                    'createdAt' => $row['createdAt'],
                    'content' => $row['content'],
                    'documents' => []
                ];
            }

            if ($row['documentId'] !== null) {
                $messages[$messageId]['documents'][] = [
                    'id' => $row['documentId'],
                    'filename' => $row['filename'],
                    'filenamePath' => $this->documentService->getDocumentPath(DocumentContextType::MESSAGE, $row['filename']),
                    'originFileName' => $row['originFileName']
                ];
            }
        }

        // On retourne une liste simple (sans clés d'index)
        return array_values($messages);
    }
}
