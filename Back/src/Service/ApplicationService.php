<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Cohort;
use App\Entity\Tracker;
use App\Entity\Database;
use App\Entity\Application;
use App\Entity\UserProfile;
use App\Entity\CohortDatabase;
use App\DBAL\Types\TrackerType;
use App\Repository\TrackerRepository;
use App\Repository\ActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\PublicationRepository;
use App\DBAL\Types\ApplicationStatusesType;
use App\Repository\ActivityDetailsRepository;

class ApplicationService
{
    public function __construct(

        private ActivityRepository           $activityRepository,
        private TrackerRepository            $trackerRepository,
        private EntityManagerInterface       $entityManager,
        private ActivityDetailsRepository    $activityDetailsRepository,
        private PublicationRepository        $publicationRepository,
    ) {}

       
    /**
     * Vérifie si l'utilisateur a déjà évalué l'application donnée
     * dans le cadre d'une assignation liée à un tracker.     *
     * @param Application $application
     * @param UserProfile $userProfile
     * @param Tracker $assignmentTracker
     *
     * @return bool
     */
    public function isApplicationEvaluatedByUser(Application $application, UserProfile $userProfile, Tracker $assignmentTracker): bool
    {

        $relatedAssignmentActivity = $this->activityRepository->findAssignmentActivityByUserAndTrackerAndApp(
            $userProfile,
            $assignmentTracker,
            $application
        );

        if (!$relatedAssignmentActivity) {
            return false;
        }

        $existingEvaluationActivityDetail = $this->activityDetailsRepository->findEvaluationDetailLinkedToAssignment(
            $relatedAssignmentActivity,
            $userProfile
        );


        return $existingEvaluationActivityDetail !== null;
    }

    /**
     * Retourne les dates clés correspondant aux différentes étapes d'une demande.
     * Pour chaque étape, la méthode recherche l’activité associée via son tracker
     * et en extrait la date de création si disponible.
     * @param Application $application
     * @return array
     */
    public function getApplicationStepDetails(Application $application): array
    {
        // Recherche action mise en step Assignement pour instruction
        $instructionTracker = $this->trackerRepository->find(TrackerType::INSTRUCTION_ASSIGNMENT);
        $instructionActivity = $this->activityRepository->findOneBy([
            'application' => $application,
            'tracker' => $instructionTracker,
        ]);

        // Recherche action mise en step Evaluation
        $evaluationTracker = $this->trackerRepository->find(TrackerType::EVALUATION_ASSIGNMENT);
        $evaluationActivity = $this->activityRepository->findOneBy([
            'application' => $application,
            'tracker' => $evaluationTracker,
        ]);

        // Recherche action mise en step Avis
        $decisionTracker = $this->trackerRepository->find(TrackerType::DECISION);
        $decisionActivity = $this->activityRepository->findOneBy(criteria: [
            'application' => $application,
            'tracker' => $decisionTracker,
        ]);

        $instructionDate = null;
        if ($instructionActivity) {
            $instructionDate = $instructionActivity->getCreatedAt()->format('Y-m-d H:i:s');
        } elseif ($evaluationActivity) {
            $instructionDate = $evaluationActivity->getCreatedAt()->format('Y-m-d H:i:s');
        }
        return [
            'created' => $application->getCreatedAt()?->format('Y-m-d H:i:s'),
            'eligibility' => $application->getSubmissionDate()?->format('Y-m-d H:i:s'),
            'instruction' => $instructionDate,
            'evaluation' => $evaluationActivity ? $evaluationActivity->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'decision' => $decisionActivity ? $decisionActivity->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'provision' => $application->getTransmittedDataDate()?->format('Y-m-d H:i:s'),
        ];
    }

    /* Récuperer la cohorte liée à une base de données */
    public function findCohort(Database $database): ?Cohort
    {
        // Récupération de la cohorte
        $firstCohort = null;
        if ($database !== null) {
            $cohortDatabase = $database->getCohortDatabases()->first();
            $firstCohort = $cohortDatabase ? $cohortDatabase->getCohort() : null;
        }
        return $firstCohort;
    }

    // Vérifier si le profil courant est autorisé pour accéder à cette demande
    public function canAccessApplication(Application $app, array $userProfiles): bool
    {
        foreach ($userProfiles as $userProfile) {
            $role = $userProfile->getRole()->value;

            switch ($role) {
                case 'ROLE_SUPERADMIN':
                    return true;

                case 'ROLE_RESEARCHER':
                    if ($app->getResearcher()?->getId() === $userProfile->getId()) {
                        return true;
                    }
                    break;

                case 'ROLE_ADMIN':
                    /** @var \App\Entity\Application $app */
                    $database = $app->getCohortDatabase();
                    $cds = $database->getCohortDatabases();
                    foreach ($cds as $cdb) {
                        /** @var \App\Entity\CohortDatabase $cdb */
                        if ($cdb->getCohort()->getUserProfiles()->contains($userProfile)) {
                            return true;
                        }
                    }
                    break;

                case 'ROLE_OPERATOR':
                    foreach ($app->getActivities() as $activity) {
                        foreach ($activity->getActivityUserProfiles() as $aup) {
                            if ($aup->getAffectedTo()?->getId() === $userProfile->getId()) {
                                $statusId = $app->getApplicationStatus()?->getId();
                                $trackerId = $activity->getTracker()?->getId();

                                if (
                                    ($statusId === ApplicationStatusesType::UNDER_REVIEW && $trackerId === TrackerType::EVALUATION_ASSIGNMENT) ||
                                    ($statusId === ApplicationStatusesType::INSTRUCTION && $trackerId === TrackerType::INSTRUCTION_ASSIGNMENT) ||
                                    (in_array($statusId, [ApplicationStatusesType::DATA_ACCESSIBLE, ApplicationStatusesType::DATA_TRANSMITTED]) && $trackerId === TrackerType::PROVISION_ASSIGNMENT)
                                ) {
                                    return true;
                                }
                            }
                        }
                    }
                    break;
            }
        }

        return false;
    }

    /**
     * Récupérer si application est evalué par un profil donné
     *
     * @param UserProfile $userProfile
     * @param Application $application
     * @return boolean
     */
    public function hasEvaluationData(UserProfile $userProfile, Application $application): bool
    {
        $assignmentTracker = $this->entityManager->getRepository(Tracker::class)->find(TrackerType::EVALUATION_ASSIGNMENT);

        $relatedAssignmentActivity = $this->activityRepository->findAssignmentActivityByUserAndTrackerAndApp($userProfile, $assignmentTracker, $application);
        if (!$relatedAssignmentActivity) {
            // Aucun lien d’évaluation trouvé
            return false;
        }
        $existingEvaluationActivityDetail = $this->activityDetailsRepository->findEvaluationDetailLinkedToAssignment($relatedAssignmentActivity,  $userProfile);

        return $existingEvaluationActivityDetail !== null;
    }

    /**
     * Fonction récursive pour parcourir les champs et extraire les références "required"
     * et leurs éventuelles valeurs associées (utile pour les sous-champs de type radio/select).
     */
    private function getRequiredFields(array $fields, string $locale,  ?string $optionValue = null,  ?string $conditionalField = null): array
    {
        $results = [];

        foreach ($fields as $field) {
            // Vérifie si le champ a une règle "required" = true
            if (!empty($field['rules']) && is_array($field['rules'])) {
                foreach ($field['rules'] as $rule) {
                    if (!empty($rule['required'])) {
                        // On stocke toujours la référence
                        $entry = ['reference' => $field['reference'] ?? null];
                        $entry['label'] = $locale === 'fr' ? $field['label']['fr'] : $field['label']['en'];
                        // Si c’est un sous-champ lié à une option (radio/select), on ajoute la valeur de l’option
                        if ($optionValue) {
                            $entry['value'] = $optionValue;
                            $entry['conditionalField'] = $conditionalField;
                            $entry['type'] = 'subField';

                        }

                        if (!empty($field['displayCondition']) && is_array($field['displayCondition'])) {
                            $entry['type'] = 'displayCondition';
                            $entry['conditions'] = [];

                            foreach ($field['displayCondition'] as $cond) {
                                $entry['conditions'][] = [
                                    'conditionalField'    => $cond['field'] ?? '',
                                    'operator' => $cond['operator'] ?? '==',
                                    'value'    => $cond['value'] ?? '',
                                ];
                            }
                        }
                        $results[] = $entry;

                        break; // on sort dès qu'on trouve un "required"
                    }
                }
            } 
            if (!empty($field['requiredOneOf']) && is_array($field['requiredOneOf'])) {
                $entry = [
                    'reference' => $field['reference'] ?? null,
                    'label' => $locale === 'fr' ? $field['label']['fr'] : $field['label']['en'],
                    'type' => 'requiredOneOf',
                    'fields' => $field['requiredOneOf'], // liste des champs concernés
                ];
                $results[] = $entry;
            }

            // Vérifie les sous-champs récursivement
            foreach (['fields', 'panels'] as $subKey) {
                if (!empty($field[$subKey]) && is_array($field[$subKey])) {
                    $results = array_merge($results, $this->getRequiredFields($field[$subKey], $locale));
                }
            }

            // Cas particulier : options (radio/select) contenant des sous-champs "subField"
            if (!empty($field['options']) && is_array($field['options'])) {
                foreach ($field['options'] as $option) {
                    if (!empty($option['subField']) && is_array($option['subField'])) {
                        $results = array_merge(
                            $results,
                            $this->getRequiredFields([$option['subField']], $locale, $option['value'], $field['reference'])
                        );
                    }
                }
            }

        }

        return $results;
    }

    
        
    /**
     *  Vérifie si tous les champs obligatoires sont remplis pour une application donnée et rend les champs manquants
     * @param Application $application
     * @param array $jsonData
     * @param string $locale
     * @return array
     */
    public function getMissedApplicationFields(Application $application, array $jsonData, string $locale): array
    {
        $requiredFields = $this->getRequiredFields($jsonData['fields'] ?? [], $locale);

        if (empty($requiredFields)) {
            return [];
        }

        $publications = $this->publicationRepository->getResponsePublicationsByApplication($application->getId());

        // Indexation des valeurs des publications par référence
        $publicationData = [];
        foreach ($publications as $publication) {
            $publicationData[$publication->getReference()] = $publication->getFieldValue();
        }

        $missedFields = [];

        // Champs gérés directement dans l'application
        $databaseRequiredFields = [
            'choice_data_base',
            'title_complet',
            'project_theme',
            'variables_interest_input',
        ];
        foreach ($requiredFields as $requiredField) {
            $ref   = $requiredField['reference'];
            $label = $requiredField['label'] ?? '';

            if (($requiredField['type'] ?? '') === 'hidden' || $label === '') {
            continue;

            }
            
            if (($requiredField['type'] ?? '') === 'requiredOneOf') {
                $isFilled = false;
                foreach ($requiredField['fields'] as $requiredOneOf) {
                  if (in_array($requiredOneOf, $databaseRequiredFields, true)) {
                    switch ($requiredOneOf) {
                        case 'variables_interest_input':
                            if (count($application->getDataCategories()) > 0) {
                                $isFilled = true;
                            }
                            break;
                    }
                  } else {
                    $value = $publicationData[$requiredOneOf] ?? null;
                    if ($value !== null && $value !== '' && $value !== [])
                       $isFilled = true;
                  }
                   if ($isFilled) {
                        break;
                    }
                }

                if (!$isFilled) {
                    $missedFields[] = [
                        'ref'   => implode(' / ', $requiredField['fields']),
                        'label' => $label,
                    ];
                }

                continue;
            }

            // Vérifie si le champ est requis selon les conditions
            if (!$this->isFieldRequired($requiredField, $publicationData)) {
                continue;
            }

           // Vérification des conditions si elles existent
            if (!empty($requiredField['conditions']) && is_array($requiredField['conditions'])) {
                $conditionsMatch = true;
                foreach ($requiredField['conditions'] as $condition) {
                    $conditionalRef = $condition['field'] ?? null;
                    $expectedValue  = $condition['value'] ?? null;
                    if ($conditionalRef === null) continue;

                    $actualValue = $publicationData[$conditionalRef] ?? null;
                    $expectedValue = $this->normalizeValue($expectedValue);
                    $actualValue   = $this->normalizeValue($actualValue);

                    if ($actualValue != $expectedValue) {
                        $conditionsMatch = false;
                        break;
                    }
                }
                if (!$conditionsMatch) {
                    // Champ non requis si conditions non respectées
                    continue;
                }
            }

            $isFilled = false;

            if (!in_array($ref, $databaseRequiredFields, true)) {
                // Vérifie si une publication contient une valeur
                $matchingKeys = array_filter(array_keys($publicationData), fn($key) => str_starts_with($key, $ref));
                foreach ($matchingKeys as $key) {
                    $value = $publicationData[$key];
                    if ($value !== null && $value !== '' && !(is_array($value) && empty($value))) {
                        $isFilled = true;
                        break;
                    }
                }
            } else {
                // Champs gérés directement dans l'application
                switch ($ref) {
                    case 'choice_data_base':
                        if ($application->getCohortDatabase() !== null) $isFilled = true;
                        break;
                    case 'title_complet':
                        if ($application->getTitle()) $isFilled = true;
                        break;
                    case 'project_theme':
                        if (count($application->getThemes()) > 0) $isFilled = true;
                        break;
                    case 'variables_interest_input':
                        if (count($application->getDataCategories()) > 0) $isFilled = true;
                        break;
                }
            }

            if (!$isFilled) {
                $missedFields[] = [
                    'ref'   => $ref,
                    'label' => $label,
                ];
            }
        }

    return $missedFields;
 }
    
    /**
     * Cette fonction permet la vérification si le champ est obligatoire selon les conditions définies sur le formulaire json
     * @param array $requiredField
     * @return bool
     */
    private function isFieldRequired(array $requiredField, array $publicationData): bool
    {
        //tableau de conditions
        if (!empty($requiredField['conditions']) && is_array($requiredField['conditions'])) {
            foreach ($requiredField['conditions'] as $condition) {
                $conditionalRef = $condition['conditionalField'] ?? null;
                $expectedValue  = $condition['value'] ?? null;
                if($conditionalRef === null) continue;

                $actualValue = $publicationData[$conditionalRef] ?? null;
                // Normalisation à par la référence responsible_processing_name qui contient l'identifiant de l'entité qui peut être égal à 1
                if($conditionalRef !== 'responsible_processing_name') {
                    $actualValue   = $this->normalizeValue($actualValue);
                }

                $expectedValue = $this->normalizeValue($expectedValue);

                // Si une condition échoue, le champ n'est pas requis
                if ($actualValue != $expectedValue) {
                    return false;
                }
            }
            return true; // toutes les conditions ok
        }

        // Ancien format simple
        if (!empty($requiredField['conditionalField'])) {
            $conditionalRef = $requiredField['conditionalField'];
            $expectedValue  = $requiredField['value'] ?? null;
            $actualValue = $publicationData[$conditionalRef] ?? null;

            $expectedValue = $this->normalizeValue($expectedValue);
            $actualValue   = $this->normalizeValue($actualValue);

            return $actualValue == $expectedValue;
        }

        // Pas de condition → requis
        return true;
    }

    /**
     * Normalise une valeur pour permettre une comparaison cohérente,
     * quel que soit son type ou son format initial.
     *
     * @param mixed $value Valeur à normaliser
     * @return mixed Valeur normalisée (booléen ou valeur d’origine)
     */
    private function normalizeValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            $lower = strtolower(trim($value));
            if ($lower === 'true' || $lower === '1' || $lower === 'yes') {
                return true;
            }
            if ($lower === 'false' || $lower === '0' || $lower === 'no' || $lower === '') {
                return false;
            }
        }

        return $value; // laisse tel quel si ce n’est ni bool ni string simple
    }


}
