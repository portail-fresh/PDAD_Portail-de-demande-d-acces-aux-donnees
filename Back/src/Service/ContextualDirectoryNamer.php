<?php

namespace App\Service;

use Vich\UploaderBundle\Mapping\PropertyMapping;
use Vich\UploaderBundle\Naming\DirectoryNamerInterface;
use App\Entity\Document;

/**
 * Classe responsable de déterminer dynamiquement le dossier de destination 
 * pour un fichier uploadé selon le contexte défini dans l'entité Document.
 */
class ContextualDirectoryNamer implements DirectoryNamerInterface
{

    /**
     * Retourne le sous-dossier de destination en fonction du contexte du document.
     *
     * Cette méthode est appelée automatiquement par VichUploader pour 
     * déterminer dans quel sous-dossier un fichier doit être enregistré.
     *
     * @param object $object Instance de l'entité liée au fichier uploadé (doit être de type Document)
     * @param PropertyMapping $mapping Informations sur le champ de l'entité concerné
     *
     * @return string Le nom du sous-dossier (ex: "message", "publication", etc.)
     */
    public function directoryName($object, PropertyMapping $mapping): string
    {

        // Vérifie que l'objet est bien une instance de Document
        if (!$object instanceof Document) {
            return '';
        }

        // Récupère le contexte défini dans le Document 
        $context = $object->getContext();

         // Retourne le nom du dossier selon le contexte défini.
        // Ce nom sera utilisé pour créer le chemin du fichier dans le système de fichiers.
        return match ($context) {
            'message' => 'message',
            'publication' => 'publication',
            'decision' => 'decision',
            'evaluation' => 'evaluation',
            'cohort_document_space' => 'cohort_document_space',
            'application_document_space' => 'application_document_space',
            'cohort' => 'cohort',
            default => 'other', // Dossier par défaut si le contexte n'est pas reconnu
        };
    }
}
