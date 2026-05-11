<?php 

namespace App\Uploader;

use Vich\UploaderBundle\Naming\NamerInterface;
use Vich\UploaderBundle\Mapping\PropertyMapping;

class PreserveExtensionNamer implements NamerInterface
{
    public function name(object $object, PropertyMapping $mapping): string
    {
        $file = $mapping->getFile($object);
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        // Remplacer espaces et caractères spéciaux
        $slugName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $originalName);
        return $slugName
            . uniqid()  
            . '.'
            . $file->getClientOriginalExtension();
            }
}
