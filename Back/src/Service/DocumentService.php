<?php

namespace App\Service;

use \Exception;
use App\Entity\Document;
use App\Entity\TypeDocument;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Vich\UploaderBundle\Handler\UploadHandler;

class DocumentService
{
    public function __construct(
        private EntityManagerInterface $em,
        private readonly UploadHandler $uploadHandler,
        private TranslatorInterface $translator,
        private string $uriPrefix,
        private readonly ParameterBagInterface   $parameters,
        private string $basePath

    ) {}

    /**
     * Ajoute ou met à jour un document avec un fichier uploadé.
     *
     * Cette fonction crée une nouvelle entité Document ou met à jour une entité existante,
     * assigne le fichier uploadé, déclenche l'upload via VichUploader, 
     * et supprime l'ancien fichier physique si besoin
     *
     * @return Document L'entité Document créée et persistée.
     */
    public function addDocument($file, $context = 'other', $type = null, ?Document $existingDocument = null): Document
    {
        // Ajouter fichier avec les verification de type document
        // Vérification taille du fichier
        $maxFileSize = $this->parameters->get('app.max_file_size');
        $uploadedFileSize = $file->getSize();
        $maxFileSizeBytes = (int) (rtrim($maxFileSize, 'M')) * 1024 * 1024; // conversion en bytes

        if ($uploadedFileSize > $maxFileSizeBytes) {
            throw new BadRequestHttpException(
                $this->translator->trans(
                    'document.upload_document.file_too_large',
                    ['%maxSize%' => $maxFileSize]
                )
            );
        
        }
        // Vérification type de document poussé si autorisé ou nn
        if (!$this->verifyTypeDocument($file)) {
                throw new BadRequestHttpException(
            $this->translator->trans('global.file_type_not_supported')
        );

        }
        if ($existingDocument) {
            // Récupération du chemin absolu de l'ancien fichier sur le disque
            $oldFilePath = $this->getAbsolutePath(
                $existingDocument->getContext(),
                $existingDocument->getFileName()
            );

            // Suppression de l'ancien fichier physique si le chemin est valide et le fichier existe
            if ($oldFilePath && file_exists($oldFilePath)) {
                @unlink($oldFilePath);
            }

            // On travaille sur l'entité existante pour la mise à jour
            $document = $existingDocument;
        } else {
            // Création d'une nouvelle entité Document si on ajoute un nouveau fichier
            $document = new Document();
        }

        // Affectation du contexte (dossier) dans lequel le fichier sera stocké
        $document->setContext($context);

        // Affectation du nouveau fichier uploadé à l'entité Document
        $document->setFile($file);
        $document->setOriginFileName($file->getClientOriginalName());

        // Déclenche l'upload via VichUploader (enregistrement physique du fichier)
        $this->uploadHandler->upload($document, 'file');

        // Si un type est fourni et qu'il ne s'agit pas d'une mise à jour, on l'ajoute
        if ($type && !$existingDocument) {
            $document->addTypeDocument($type);
        } 

        // Si c'est une création, on persiste l'entité Document pour l'ajouter à la base
        if (!$existingDocument) {
            $this->em->persist($document);
        }

        // Retourne l'entité Document (mise à jour ou créée)
        return $document;
    }

    public function deleteDocumentAndEntity(Document $document): void
    {
        $filePath = $this->getAbsolutePath(
            $document->getContext(),
            $document->getFileName()
        );

        // Suppression de l'ancien fichier physique si le fichier existe
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }


    /**
     * Vérifie si le fichier uploadé est d'un type autorisé.
     */
    public function verifyTypeDocument($file, bool $isImage = false): bool
    {
        // Liste des types MIME pour les images uniquement
        $imageMimeTypes = [
            'image/jpeg', // JPG
            'image/png', // PNG
            'image/gif', // GIF
            'image/webp', // WEBP
            'image/avif', // AVIF
            'image/svg+xml' // SVG
        ];

        // Liste complète des types MIME autorisés
        $allowedMimeTypes = [
            'application/pdf', // PDF
            ...$imageMimeTypes,
            'application/msword', // .doc
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // .docx
            'text/plain',  // .txt
            'application/vnd.ms-excel', // .xls
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
            'application/vnd.ms-excel.sheet.macroEnabled.12', // .xlsm
            'application/octet-stream', // ajouté pour compatibilité Excel
            'text/csv', // .csv standard
            'application/csv', // .csv parfois identifié ainsi
            'application/vnd.oasis.opendocument.text', // .odt
            'application/vnd.oasis.opendocument.spreadsheet', // .ods
            'application/vnd.ms-powerpoint', // .ppt
            'application/vnd.openxmlformats-officedocument.presentationml.presentation', // .pptx
        ];

        // Vérifie si le type MIME du fichier correspond à l'un des types autorisés
        // Si on veut uniquement des images, on ne vérifie que les types image
        $typesToCheck = $isImage ? $imageMimeTypes : $allowedMimeTypes;

        return in_array($file->getMimeType(), $typesToCheck, true);
    }

    public function getDocumentPath(?string $context, ?string $filename, bool $withExt = false): ?string
    {
        if ($context && $filename) {
            if ($withExt === true) {
                return $this->uriPrefix . '/' . $context . '/' . $filename;;
            }
            $filePath = '/api'.$this->uriPrefix . '/' . $context . '/' . $filename;
            
            $filePathSansExt = substr($filePath, 0, strrpos($filePath, '.'));
            return $filePathSansExt;
        }

        return null;
    }

    /**
     * Retourne le chemin absolu du fichier (pour accès serveur).
     */
    public function getAbsolutePath(?string $context, ?string $filename): ?string
    {
        if ($context && $filename) {
            return $this->basePath . '/' . $context . '/' . $filename;
        }

        return null;
    }

    /**
     * Copier une image à partir d une image déja existante
     */
    public function copyDocument(Document $document, ?TypeDocument $type = null): Document
    {
        $context = $document->getContext();
        $filename = $document->getFilename();
        $originFilename = $document->getOriginFileName();

        // Récupérer le chemin absolu du fichier source
        $originalFilePath = $this->getAbsolutePath($context, $filename);

        // Générer un nouveau nom de fichier
        // Extraire le nom de base (sans extension)
        $baseName = strtolower(pathinfo($originFilename, PATHINFO_FILENAME)); // 'image'
        $extension = pathinfo($originFilename, PATHINFO_EXTENSION); // 'jpg'

        // Générer un hash
        $hash = bin2hex(random_bytes(8));

        // Créer le nouveau nom de fichier
        $newFilename = sprintf('%s-%s.%s', $baseName, $hash, $extension);
        $newFilePath = $this->basePath . '/' . $context . '/' . $newFilename;
        if (!file_exists($originalFilePath)) {
            throw new \Exception("Fichier original introuvable");
        }

        copy($originalFilePath, $newFilePath);
        $newDocument = new Document();
        $newDocument->setContext($context);
        $newDocument->setFilename($newFilename);
        $newDocument->setOriginFileName($originFilename);
        // Si un type est fourni 
        if ($type) {
            $newDocument->addTypeDocument($type);
        } 
        return $newDocument;
    }
}
