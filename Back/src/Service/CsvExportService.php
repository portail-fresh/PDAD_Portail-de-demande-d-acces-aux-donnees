<?php

namespace App\Service;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService
{
    public function exportApplications(array $applicationsData): StreamedResponse
    {
        $currentDate = (new \DateTime())->format('Y-m-d_H:i:s');
        $filename = "liste-applications"."_$currentDate.csv";
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $handle = fopen('php://output', 'w');

        // Ajouter BOM UTF-8 pour forcer l'encodage dans Excel
        fwrite($handle, "\xEF\xBB\xBF");


        // Définir les en-têtes du fichier CSV
        $headers = [
            'Numéro de la demande',
            'Date',
            'Initié par',
            'Nom du projet',
            'Acronyme',
            'Cohortes',
            'Thème(s)',
            'BDD',
            'Statut',
            'Résumé du projet',
            'Résumé public',
            'Objectif principal',
            'Objectif(s) secondaire(s)',
            'Originalité du projet et impact potentiel des résultats attendus',
            'Valorisation attendue',
            'Date de début prévisionnelle du projet',
            'Date de fin prévisionnelle du projet',
            'Budget du projet',
            'Budget pour l\'accès aux données',
            'Sources de financement'
        ];

        $sheet->fromArray($headers, null, 'A1');

        // Remplir les données
        $row = 2;
        $applications = isset($applicationsData['data']) ? $applicationsData['data'] : $applicationsData;
        foreach ($applications as $application) {

            $sheet->fromArray([
                $application['reference'],
                $application['createdAt'],
                $application['fullName'],
                $application['projectName'],
                $application['acronym'],
                $application['cohortName'],
                isset($application['themes']) && is_array($application['themes'])
                    ? implode(', ', array_column($application['themes'], 'name'))
                    : '',
                $application['database'],
                $application['status'],
                $this->cleanText($application['project_resume']),
                $this->cleanText($application['project_synthese']),
                $this->cleanText($application['project_object_principal']),
                $this->cleanText($application['project_object_secondary']),
                $this->cleanText($application['project_originility']),
                $this->cleanText($application['project_valuation']),
                isset($application['project_start_date'])
                    ? (new \DateTime($application['project_start_date']))->format('d/m/Y')
                    : '',
                isset($application['project_end_date'])
                    ? (new \DateTime($application['project_end_date']))->format('d/m/Y')
                    : '',
                $application['project_budget'] ?? '',
                $application['data_access_budget'] ?? '',
                $application['projet_funding'] ?? '',

            ], null, 'A' . $row++);
        }
        // Utiliser le writer CSV
        $writer = new Csv($spreadsheet);
        $writer->setDelimiter(';'); // Délimiteur standard en CSV français
        $writer->setEnclosure('"');
        $writer->setSheetIndex(0);

        // Réponse Symfony pour le téléchargement
        $response = new StreamedResponse(function () use ($writer) {
            // Ajouter BOM UTF-8 pour que Excel reconnaisse bien les caractères
            echo "\xEF\xBB\xBF";
            $writer->save('php://output');
        });


        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * Nettoie le texte pour l’export CSV (supprime HTML, caractères spéciaux et espaces)
     * @param string|null $text
     * @return string
     */
    private function cleanText(?string $text): string
    {
        return trim(
            html_entity_decode(
                strip_tags($text ?? ''),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        );
    }
}
