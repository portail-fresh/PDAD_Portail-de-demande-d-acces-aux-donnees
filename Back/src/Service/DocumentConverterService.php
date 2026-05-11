<?php

namespace App\Service;

use \Exception;
use App\Entity\Document;
use Doctrine\ORM\EntityManagerInterface;
use Vich\UploaderBundle\Handler\UploadHandler;

class DocumentConverterService
{
    private string $libreOfficePath;
    public function __construct(
    string $libreOfficePath = 'soffice'  // ou 'libreoffice' si tu préfères
    ) {
        $this->libreOfficePath = $libreOfficePath;
    }

    /**
     * Convertit un fichier Word ou Excel en PDF
     *
     * @param string $inputPath Chemin complet du fichier source
     * @param string|null $outputDir Dossier de sortie (optionnel)
     * @return string Chemin du PDF généré
     * @throws \Exception
     */
    public function convertToPdf(string $inputPath, ?string $outputDir = null): string
    {
        if (!file_exists($inputPath)) {
            throw new \Exception("Le fichier source n'existe pas : $inputPath");
        }
        $profileDir = sys_get_temp_dir() . '/lo-profile-' . uniqid();
        @mkdir($profileDir, 0700, true);
 
        $cmd = 'HOME=/tmp "' . escapeshellcmd($this->libreOfficePath) . '" ' .
       '--headless --nologo --nofirststartwizard --norestore ' .
       '-env:UserInstallation=file://' . escapeshellarg($profileDir) .
       ' --convert-to pdf';
        // $cmd = '"'.escapeshellcmd($this->libreOfficePath) . '" --headless --convert-to pdf';

        if ($outputDir) {
            $cmd .= ' --outdir ' . escapeshellarg(realpath($outputDir));
        }

        $cmd .= ' ' . escapeshellarg(realpath($inputPath));

        exec($cmd . ' 2>&1', $output, $returnVar);

        if ($returnVar !== 0) {
            throw new \Exception("Erreur lors de la conversion de $inputPath en PDF");
        }

        // Déterminer le chemin du PDF généré
        $pdfFileName = pathinfo($inputPath, PATHINFO_FILENAME) . '.pdf';
        $pdfPath = $outputDir ? rtrim($outputDir, '/\\') . '/' . $pdfFileName
                               : dirname($inputPath) . '/' . $pdfFileName;

        if (!file_exists($pdfPath)) {
            throw new \Exception("PDF non généré : $pdfPath");
        }

        return $pdfPath;
    }
}