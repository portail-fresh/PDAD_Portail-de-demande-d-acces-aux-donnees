<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EntityValidatorService
{
    public function __construct(
        private EntityManagerInterface $em,
        private TranslatorInterface $translator
    ) {}

   /**
     * Récupère une entité par ID, renvoie une JsonResponse 404 si introuvable
     */
    public function validateEntity(string $entityClass, int|string $id, string $errorKey = 'global.request_not_found'): mixed
    {
        $entity = $this->em->getRepository($entityClass)->find($id);

        if (!$entity) {
        throw new NotFoundHttpException($this->translator->trans($errorKey));
    }

        return $entity;
    }
}
