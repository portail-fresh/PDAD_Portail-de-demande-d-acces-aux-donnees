<?php
// src/Service/PdfGeneratorService.php
namespace App\Service;

use App\DBAL\Types\DocumentContextType;
use App\Entity\Document;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Twig\Environment;
use App\Entity\Application;
use App\Repository\TypeDocumentRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class PdfGeneratorService
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ApplicationService $applicationService,
        private TypeDocumentRepository $typeDocumentRepository,
        private readonly TranslatorInterface $translator,
        private  LoggerInterface $logger,
        private readonly DocumentService $documentService
    ) {}

    public function generateApplicationPdf(Application $application, string $logoUrl, string $lang = 'fr', ?string $documentVariablesInterestFile = null, ?string $documentVariableInterestFileName = '', array $publicationValues = []): string
    {
        try {
         $template = match ($lang) {
            'en' => 'global/pdf/export-application-en.html.twig',
            default => 'global/pdf/export-application-fr.html.twig',
         };
         
        $html = $this->twig->render($template, [
            'application' => $application,
            'logoPath' => $logoUrl,
            'publicationValues' => $publicationValues,
            'documentVariablesInterestFile' => $documentVariablesInterestFile,
            'documentVariableInterestFileName' => $documentVariableInterestFileName ?? '',
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isPhpEnabled', true);
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la génération du document PDF', [
                'marker' => 'DOCUMENT_UPLOAD',
                'application' => $application->getId(),
                'exception' => $e,
            ]);

            throw new \RuntimeException($this->translator->trans('global.catch_exeption'));
        }
    }

    /**
     * Cette fonction se charge de générer le document application pdf
     */
    public function generatePdfDocumentOnSubmissionApplication (Application $application, array $publicationValues = []): Document
    {
        try {
            $html = $this->twig->render('global/pdf/application_content.html.twig', [
                'application' => $application,
                'publicationValues' => $publicationValues,
            ]);

            $options = new Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isPhpEnabled', true);
            $options->set('defaultFont', 'Arial');
            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdfContent = $dompdf->output();

            // Nettoyer le nom du fichier
            $rawTitle = $application->getTitle();
            $safeTitle = preg_replace('/[\/\\\\:*?"<>|]/', '', $rawTitle);

            // Enregistrer dans un fichier temporaire
            $tempDir = sys_get_temp_dir();
            $filename = 'Contrat-' . $safeTitle. '.pdf';
            $tempFilePath = $tempDir . DIRECTORY_SEPARATOR . $filename;
            file_put_contents($tempFilePath, $pdfContent);
            // Convertir en UploadedFile pour le service d’upload
            $uploadedFile = new UploadedFile(
                $tempFilePath,
                $filename,
                'application/pdf',
                null,
                true
            );
            $cohort = $this->applicationService->findCohort($application->getCohortDatabase());
            if (!$cohort) {
                throw new \LogicException($this->translator->trans('global.cohort_not_found'));
            }
            $internalTypeDocument = $this->typeDocumentRepository->getInternalTypeDocumentByCohort($cohort->getId());

            return $this->documentService->addDocument($uploadedFile, DocumentContextType::APPLICATION_DOCUMENT_SPACE, $internalTypeDocument);
        } catch (\Exception $e) {

            throw new \RuntimeException('Erreur lors de la génération du document PDF : ' . $e->getMessage(), 0, $e);
        }

    }

}
