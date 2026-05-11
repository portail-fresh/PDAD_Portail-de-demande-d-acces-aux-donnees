<?php
namespace App\Service;

use Twig\Environment;
use App\Entity\Application;
use Psr\Log\LoggerInterface;


class WordGeneratorService
{
    public function __construct(
        private readonly Environment $twig,
        private string $pandocPath,
        private LoggerInterface $logger,
    ) {
        $this->pandocPath = $pandocPath;

    }
 

    /**
     * Cette fonction se charge de générer un document word à partir d'un html
     */
    public function generateWordFromHtml(Application $application, string $safeTitle, array $publicationValues = []): string
    {
        try {
            
            $html = $this->twig->render('global/pdf/application_content.html.twig', [
                'application' => $application,
                'publicationValues' => $publicationValues,
            ]);

            // Créer un fichier HTML temporaire
            $tempHtmlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pandoc_' . uniqid() . '.html';
            file_put_contents($tempHtmlFile, $html);


            $outputFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Contrat-' . $safeTitle . '.docx';

            // Commande Pandoc 
            $pandocExe = escapeshellcmd($this->pandocPath); 

            $cmd = sprintf(
                '%s %s -f html -o %s',
                $pandocExe,
                escapeshellarg($tempHtmlFile),
                escapeshellarg($outputFile)
            );
            // Exécuter Pandoc et tracer log
            $logFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pandoc_log.txt';
            exec($cmd . " > \"$logFile\" 2>&1", $output, $returnCode);

            if ($returnCode !== 0) {
                throw new \RuntimeException("Erreur conversion HTML to Word");
            }
            unlink($tempHtmlFile);

            return $outputFile;
        } catch (\Exception $e) {
                // Log interne
            $this->logger->error('Word generation failed', [
                'exception' => $e,
            ]);

            // Message erreur
            throw new \RuntimeException(
                'Erreur lors de la génération du document Word.'
            );
        }

    }

}


