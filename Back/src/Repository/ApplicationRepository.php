<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Application;
use App\DBAL\Types\TrackerType;
use App\Service\DocumentService;
use App\Service\PaginationService;
use App\Service\ApplicationService;
use Doctrine\Persistence\ManagerRegistry;
use App\DBAL\Types\ApplicationStatusesType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<Application>
 */
class ApplicationRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private PaginationService        $paginationService,
        private ApplicationService       $applicationService,
        private DocumentService          $documentService,
        private TrackerRepository        $trackerRepository,

    ) {
        parent::__construct($registry, Application::class);
    }

    
        
    /**
     * Récupère une liste paginée de candidatures pour l'utilisateur actuel en fonction des paramètres spécifiés
     * @param array $parameters 
     * @return array
     */
    public function getApplicationListByRole(array $parameters): array
    {

        // Récupération des paramètres avec valeurs par défaut
        $page = $parameters['nbPage'] ?? null;
        $itemsPerPage = $parameters['itemsPerPage'] ?? null;
        $orderBy = $parameters['orderBy'] ?? 'createdAt';
        $direction = strtoupper($parameters['direction'] ?? 'DESC');
        $search = $parameters['search'] ?? [];
        $userProfiles = $parameters['userProfiles'];
        $locale = $parameters['locale'];
        $isExport = $parameters['isExport'] ?? null;


        // Charger les données des applications
        $queryBuilder = $this->createQueryBuilder('app')
            ->select([
                'partial app.{id, reference, updatedAt, title, createdAt, acronym, eligible, draft, transmittedDataDate}',
                'partial stp.{id, name}',
                'partial s.{id, name, nameEn, statusKey, colorCode}',
                'partial rsUser.{id, firstname, lastname}',
                'partial rs.{id}',
                'partial db.{id, name}',
                'partial cohortDatabases.{id}',
                'partial coh.{id, name}',
                'partial t.{id, name, description}',
                'partial acts.{id}',
                'partial tracker.{id}',
                'partial affected.{id}'
            ])
            ->leftJoin('app.step', 'stp')
            ->leftJoin('app.researcher', 'rs')
            ->leftJoin('rs.user', 'rsUser')
            ->leftJoin('app.applicationStatus', 's')
            ->leftJoin('app.cohortDatabase', 'db')
            ->leftJoin('db.cohortDatabases', 'cohortDatabases')
            ->leftJoin('cohortDatabases.cohort', 'coh')
            ->leftJoin('app.themes', 't')
            ->leftJoin('app.activities', 'acts')
            ->leftJoin('acts.activityUserProfiles', 'activityUserProfiles')
            ->leftJoin('acts.tracker', 'tracker')
            ->leftJoin('acts.createdBy', 'affected')
    
            ;
            
           // Ajout données au cas de l'esport csv         
            if(isset($isExport) && $isExport === true) {
                $queryBuilder->leftJoin('app.publications', 'publication')
                 ->leftJoin('publication.type', 'publicationType')
                ->andWhere('publicationType.type = :type')
                ->setParameter('type', 'response')
                ->addSelect( 'partial publication.{id,reference, fieldValue}')
                ->andWhere('publication.reference IN (:exportInputs)')
                ->setParameter('exportInputs', 
                [
                    'project_resume', 
                    'project_synthese', 
                    'project_object_principal',
                    'project_object_secondary',
                    'project_theme',
                    'project_originility',
                    'project_valuation',
                    'project_start_date',
                    'project_end_date',
                    'project_budget',
                    'data_access_budget',
                    'projet_funding'
                ])

                ;
            }
        // Analyser les rôles des userProfiles
        $hasSuperAdminRole = false;
        $hasOperatorRole = false;
        $operatorUserProfile = null;
        $orConditions = $queryBuilder->expr()->orX();

        $hasSuperAdminRole = !empty(array_filter(
            $userProfiles,
            fn($profile) => $profile->getRole()->value === 'ROLE_SUPERADMIN'
        ));
        if(!$hasSuperAdminRole) {
            foreach ($userProfiles as $index => $userProfile) {
                // Les demandes associées à des profils archivés (admin ou intervenant dans notre cas) sont exclues du résultat
                if ($userProfile->isArchived()) {
                    continue; // on ignore les profils archivés
                }
                $role = $userProfile->getRole()->value;
                $profileId = $userProfile->getId();

                switch ($role) {
                
                    case 'ROLE_RESEARCHER':
                        // RESEARCHER : voir uniquement les applications qu'il a créées
                        $orConditions->add('rs.id = :researcher_' . $index);
                        $queryBuilder->setParameter('researcher_' . $index, $profileId);

                        break;

                    case 'ROLE_ADMIN':
                        // ADMIN : voir les applications appartenant à sa cohorte
                        $orConditions->add(':userProfile_' . $index . ' MEMBER OF coh.userProfiles');
                        $queryBuilder->setParameter('userProfile_' . $index, $userProfile);
                        break;

                    case 'ROLE_OPERATOR':
                        $hasOperatorRole = true;
                        $operatorUserProfile = $userProfile;
                        $operatorCondition = $queryBuilder->expr()->andX(
                            'activityUserProfiles.affectedTo = :userProfile_' . $index,
                            $queryBuilder->expr()->orX(
                                // Évaluation : statut UNDER_REVIEW + tracker EVALUATION_ASSIGNMENT
                                $queryBuilder->expr()->andX(
                                    's.id = :evaluationStatus',
                                    'tracker.id = :evaluationTracker'
                                ),
                                // Instruction : statut INSTRUCTION + tracker INSTRUCTION_ASSIGNMENT
                                $queryBuilder->expr()->andX(
                                    's.id = :instructionStatus',
                                    'tracker.id = :instructionTracker'
                                ),
                                // Provision : statuts DATA_ACCESSIBLE/DATA_TRANSMITTED + tracker PROVISION_ASSIGNMENT
                                $queryBuilder->expr()->andX(
                                    's.id IN (:provisionStatuses)',
                                    'tracker.id = :provisionTracker'
                                )
                            )
                        );

                        $orConditions->add($operatorCondition);
                        $queryBuilder->setParameter('userProfile_' . $index, $userProfile);

                        break;
                }
            }
            if ($orConditions->count() === 0) {
                return [];
             }
            $queryBuilder->andWhere($orConditions);

        }
    

        // Paramètres spécifiques pour OPERATOR (définis une seule fois)
        if (!$hasSuperAdminRole && $hasOperatorRole) {
            $queryBuilder
                ->setParameter('evaluationStatus', ApplicationStatusesType::UNDER_REVIEW)
                ->setParameter('evaluationTracker', TrackerType::EVALUATION_ASSIGNMENT)
                ->setParameter('instructionStatus', ApplicationStatusesType::INSTRUCTION)
                ->setParameter('instructionTracker', TrackerType::INSTRUCTION_ASSIGNMENT)
                ->setParameter('provisionStatuses', [
                    ApplicationStatusesType::DATA_ACCESSIBLE,
                    ApplicationStatusesType::DATA_TRANSMITTED,
                ])
                ->setParameter('provisionTracker', TrackerType::PROVISION_ASSIGNMENT);
        }

        // Règles spéciales pour ADMIN et SUPERADMIN
        // Exclure les demandes en statut "NEW_DEMAND" et en brouillon,
        // sauf si le chercheur est l'utilisateur connecté
        $adminOrSuperAdminProfiles = array_filter($userProfiles, function ($profile) {
            return in_array($profile->getRole()->value, ['ROLE_ADMIN', 'ROLE_SUPERADMIN']);
        });
        if (!empty($adminOrSuperAdminProfiles)) {

            $currentUserProfileIds = array_map(fn($up) => $up->getId(), $userProfiles);
            
            // Exclure uniquement les lignes où : NEW_DEMAND ET draft = true ET pas créé par moi
            $queryBuilder->andWhere(
                $queryBuilder->expr()->not(
                    $queryBuilder->expr()->andX(
                        's.id = :newDemand',   // C'est NEW_DEMAND
                        'app.draft = true',   // ET draft = true
                        'rs.id NOT IN (:currentUserProfileIds)' // ET pas créé par un des profils user connecté
                    )
                )
            );
            $queryBuilder->setParameter('newDemand', ApplicationStatusesType::NEW_DEMAND);
            $queryBuilder->setParameter('currentUserProfileIds', $currentUserProfileIds);
        }


        // Tri
        if ($orderBy && $direction) {
         $direction = strtoupper($direction);

            switch ($orderBy) {
                case 'createdAt':
                case 'updatedAt':
                case 'title':
                case 'reference':
                case 'acronym':
                    $queryBuilder->addOrderBy('app.' . $orderBy, $direction);
                    break;

                case 'fullName':
                    $queryBuilder->addSelect("CONCAT(rsUser.firstname, ' ', rsUser.lastname) AS HIDDEN fullNameSort")->orderBy('fullNameSort', $direction);
                    $queryBuilder->addOrderBy('app.id', $direction);
                    break;
                case 'bdd':
                $queryBuilder->addOrderBy('coh.name', $direction);
                break;
                case 'status':
                    if ($locale === 'en') {
                    $queryBuilder->addOrderBy('COALESCE(s.nameEn, s.name)', $direction);
                    } else {
                    $queryBuilder->addOrderBy('s.name', $direction);
                    }
                break;
                default:
                    throw new \InvalidArgumentException("Champ de tri non valide : " . $orderBy);
            }

            // Toujours un tri secondaire stable pour éviter les sauts aléatoires
            if ($orderBy !== 'createdAt') {
                $queryBuilder->addOrderBy('app.createdAt', 'DESC');
            }
            $queryBuilder->addOrderBy('app.id', 'DESC');
        }

        // Filtres de recherche
        foreach ($search as $field => $value) {
            if (empty($value)) continue;

            $value = trim(mb_strtolower($value));

            switch($field) {
                case 'fullName':
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->orX(
                            $queryBuilder->expr()->like('LOWER(rsUser.firstname)', ':fullName'),
                            $queryBuilder->expr()->like('LOWER(rsUser.lastname)', ':fullName')
                        )
                    );
                    $queryBuilder->setParameter('fullName', '%' . $value . '%');
                    break;

                case 'projectName':
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->like('LOWER(app.title)', ':projectName')
                    );
                    $queryBuilder->setParameter('projectName', '%' . $value . '%');
                    break;

                case 'acronym':
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->like('LOWER(app.acronym)', ':acronym')
                    );
                    $queryBuilder->setParameter('acronym', '%' . $value . '%');
                    break;

                case 'database':
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->like('LOWER(db.name)', ':database')
                    );
                    $queryBuilder->setParameter('database', '%' . $value . '%');
                    break;

                case 'cohortName':
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->like('LOWER(coh.name)', ':cohortName')
                    );
                    $queryBuilder->setParameter('cohortName', '%' . $value . '%');
                    break;

                case 'status':
                    $rawValue = $search['status'] ?? null;

                    if (is_string($rawValue)) {
                        $statusIds = json_decode($rawValue, true);
                    } else {
                        $statusIds = $rawValue;
                    }

                    if (!empty($statusIds) && is_array($statusIds)) {
                        $queryBuilder->andWhere('s.id IN (:statusIds)');
                        $queryBuilder->setParameter('statusIds', $statusIds);
                    }
                    break;

                case 'dateStart':
                    $queryBuilder->andWhere('app.createdAt >= :dateStart');
                    $queryBuilder->setParameter('dateStart', $value . ' 00:00:00');
                    break;

                case 'dateEnd':
                    $queryBuilder->andWhere('app.createdAt <= :dateEnd');
                    $queryBuilder->setParameter('dateEnd', $value . ' 23:59:59');
                    break;

                case 'updatedAtStart':
                    $queryBuilder->andWhere('app.updatedAt >= :updatedAtStart');
                    $queryBuilder->setParameter('updatedAtStart', $value . ' 00:00:00');
                    break;

                case 'updatedAtEnd':
                    $queryBuilder->andWhere('app.updatedAt <= :updatedAtEnd');
                    $queryBuilder->setParameter('updatedAtEnd', $value . ' 23:59:59');
                    break;
                case 'databaseIds':
                    $databaseIds = is_string($value) ? json_decode($value, true) : $value;
                    if (!empty($databaseIds) && is_array($databaseIds)) {
                        $queryBuilder->andWhere('db.id IN (:databaseIds)');
                        $queryBuilder->setParameter('databaseIds', $databaseIds);
                    }
                    break;

                case 'themeIds':
                    $themeIds = is_string($value) ? json_decode($value, true) : $value;
                    if (!empty($themeIds) && is_array($themeIds)) {
                        $orX = $queryBuilder->expr()->orX();

                        foreach ($themeIds as $index => $themeId) {
                            $paramName = 'themeId_' . $index;
                            $orX->add(":$paramName MEMBER OF app.themes");
                            $queryBuilder->setParameter($paramName, $themeId);
                        }
                        $queryBuilder->andWhere($orX);
                    }
                    break;
            }
        }
        
        // Exécution de la requête
        $results = $queryBuilder->getQuery()->getArrayResult();
        // Préparation pour le calcul d'évaluation (OPERATOR)
        $assignmentTracker = null;
        if ($hasOperatorRole) {
            $assignmentTracker = $this->trackerRepository->find(TrackerType::EVALUATION_ASSIGNMENT);
        }
        // Formatage des résultats
        $flattenedResults = array_map(function ($item) use ($locale, $hasOperatorRole, $operatorUserProfile, $assignmentTracker, $userProfiles, $isExport) {
            $themes = [];
            $cohortName = null;
            $cohortId = null;

            //parametre la premiére cohorte
            $cohorts = array_column($item['cohortDatabase']['cohortDatabases'] ?? [], 'cohort');
            if (!empty($cohorts)) {
                $cohortName = $cohorts[0]['name'] ?? null;
                $cohortId = $cohorts[0]['id'] ?? null;
            }

            // Récupération des thèmes
            if (isset($item['themes']) && is_array($item['themes'])) {
                foreach ($item['themes'] as $theme) {
                    if (isset($theme['id'])) {
                        $themes[] = [
                            'id' => $theme['id'],
                            'name' => $theme['name'] ?? null,
                            'description' => $theme['description'] ?? null,
                        ];
                    }
                }
            }

            $publications = [];
            if($isExport) {
                if (isset($item['publications']) && is_array($item['publications'])) {
                    foreach ($item['publications'] as $publication) {
                        if (isset($publication['reference'])) {
                            $reference = $publication['reference'];
                            $publications[$reference] = $publication['fieldValue'] ?? null;
                        }
                    }
                }
            }

            $researcher = $item['researcher']['user'] ?? null;
            $step = $item['step'] ?? null;
            $status = $item['applicationStatus'] ?? null;
            $db = $item['cohortDatabase'] ?? null;
            $isDraft = $item['draft'];
            $statusId = $status['id'] ?? null;
            $statusColor = $status['colorCode'] ?? null;
            $statusKey = $status['statusKey'] ?? null;

            // Données de base
            $result = [
                'id' => $item['id'],
                'reference' => $item['reference'],
                'fullName' => ($researcher['firstname'] ?? '') . ' ' . ($researcher['lastname'] ?? ''),
                'acronym' => $item['acronym'],
                'eligible' => $item['eligible'],
                'isDraft' => $isDraft,
                'projectName' => $item['title'],
                'status' => $locale === 'en' ? $status['nameEn'] : $status['name'],
                'statusId' => $statusId,
                'colorCode' => $statusColor,
                'statusKey' => $statusKey,
                'step' => isset($step['id']) ? $step['id'] - 1 : null,
                'database' => $db['name'] ?? null,
                'createdAt' => isset($item['createdAt']) && $item['createdAt'] instanceof \DateTimeInterface
                    ? $item['createdAt']->format('Y-m-d H:i:s')
                    : null,
                'updatedAt' => isset($item['updatedAt']) && $item['updatedAt'] instanceof \DateTimeInterface
                    ? $item['updatedAt']->format('Y-m-d H:i:s')
                    : null,
                'themes' => $themes,
                'cohortId' => $cohortId,
                'cohortName' => $cohortName,
                'transmittedDataAt' => $item['transmittedDataDate']
            ];
            if($isExport === true) {
                $result += [
                    'project_resume'           => $publications['project_resume'] ?? null,
                    'project_synthese'         => $publications['project_synthese'] ?? null,
                    'project_object_principal' => $publications['project_object_principal'] ?? null,
                    'project_object_secondary' => $publications['project_object_secondary'] ?? null,
                    'project_theme'            => $publications['project_theme'] ?? null,
                    'project_originility'      => $publications['project_originility'] ?? null,
                    'project_valuation'        => $publications['project_valuation'] ?? null,
                    'project_start_date'       => $publications['project_start_date'] ?? null,
                    'project_end_date'         => $publications['project_end_date'] ?? null,
                    'project_budget'           => $publications['project_budget'] ?? null,
                    'data_access_budget'       => $publications['data_access_budget'] ?? null,
                    'projet_funding'           => $publications['projet_funding'] ?? null,
                ];
            }

            // Récuperer les user profiles qui ont une relation a cette la cohorte de l'application non archivés
            $cohortUserProfiles = array_filter($userProfiles, function ($profile) use ($cohortId) {
                return $profile->getCohort() && $profile->getCohort()->getId() === $cohortId && !$profile->isArchived();
            });
            // Intégration des actions
            $result['actions'] = $this->calculateActionsForApplication($item, $cohortUserProfiles, $statusId, $isDraft);

            // Ajout de l'état d'évaluation pour OPERATOR
            if ($hasOperatorRole && $operatorUserProfile && $assignmentTracker) {
                $application = $this->find($item['id']);
                $result['isEvaluated'] = $this->applicationService->isApplicationEvaluatedByUser(
                    $application,
                    $operatorUserProfile,
                    $assignmentTracker
                );
            }

            return $result;
        }, $results);
        // Pagination si demandée
        if ($page && $itemsPerPage) {
            $flattenedResults = $this->paginationService->paginateArray($flattenedResults, $page, $itemsPerPage);
        }

        return $flattenedResults;
    }
 

        
    /**
     * Calcule les actions disponibles pour une application selon les profils utilisateur
     * @return array
     */
    public function calculateActionsForApplication(array $applicationData, array $userProfiles, ?int $statusId, bool $isDraft): array
    {
        // Actions de base disponibles pour tous
        $finalActions = [
            'document_space' => true,        // Espace documentaire
            'view_details' => false,          // Voir détails
            'can_edit' => false,            // Modifier la demande (chercheur)
            'can_assign' => false,          // Assigner des intervenants (admin)
            'can_make_decision' => false,   // Rendre une décision (admin)
            'can_evaluate' => false,        // Évaluer/donner avis (operator)
            'can_transmit_data' => false,   // Trasmission des données pour les data manager
            'is_owner' => false,            // Est-ce que l'utilisateur est le propriétaire
            'can_resolve' => false,         // Est-ce que l'utilisateur peut résoudre le commentaire (operator)
            'edit_reason' => null,           // Raison pour laquelle il peut éditer
            'eligibility_can_accept' => false     // Accepter la demande en éligibilité par administrateur actif
        ];

        // Parcourir tous les profils utilisateur et fusionner les actions
        foreach ($userProfiles as $userProfile) {
            $roleActions = $this->getActionsForRole($applicationData, $userProfile, $statusId, $isDraft);
            // Fusionner les actions (prendre la plus permissive)
            foreach ($roleActions as $action => $allowed) {
                if ($allowed && isset($finalActions[$action])) {
                    $finalActions[$action] = true;
                }

                // Cas spéciaux pour les informations contextuelles
                if ($action === 'is_owner' && $allowed) {
                    $finalActions['is_owner'] = true;
                }
                if ($action === 'edit_reason' && $allowed) {
                    $finalActions['edit_reason'] = $roleActions['edit_reason'];
                }
                // Cas d'acceptation demande si profil admin actif existe même s'il s'agit de sa propre demande
                 if ($action === 'eligibility_can_accept' && $allowed) {
                    $finalActions['eligibility_can_accept'] = $roleActions['eligibility_can_accept'];
                }
            }
        }

        return $finalActions;
    }

    /**
     * Détermine les actions disponibles pour un rôle spécifique
     */
    private function getActionsForRole(array $applicationData, $userProfile, ?int $statusId, bool $isDraft): array
    {

        //  Récupération de l'entité Application si l'id existe
        $application = null;
        if (isset($applicationData['id'])) {
            $application = $this->find($applicationData['id']); 
        }

        $role = $userProfile->getRole()->value;
        $researcherId = $applicationData['researcher']['id'] ?? null;
        $isEligible = $applicationData['eligible'] ?? false;
        $isOwner = $researcherId === $userProfile->getId();
        $actions = [
            'document_space' => true,
            'view_details' => true,
            'can_edit' => false,
            'can_assign' => false,
            'can_make_decision' => false,
            'can_evaluate' => false,
            'can_transmit_data' => false,
            'is_owner' => $isOwner,
            'can_resolve' => false,   
            'edit_reason' => null,
            'eligibility_can_accept' => false          
        ];
        switch ($role) {
            case 'ROLE_SUPERADMIN':
                // SUPERADMIN : Visualisation complète uniquement
                $actions['view_details'] = true;
                break;

            case 'ROLE_ADMIN':
                $actions['view_details'] = true;

                // ADMIN : Toutes les actions administratives , on exclut l'admin qui initié l'application
                if ($researcherId != $userProfile->getId()) {
                    if (
                        $statusId == ApplicationStatusesType::NEW_DEMAND  && $isEligible ||
                        in_array(
                            $statusId,
                            [ApplicationStatusesType::INSTRUCTION, ApplicationStatusesType::SUBMITTED, ApplicationStatusesType::UNDER_REVIEW, ApplicationStatusesType::INQUIRY_REQUESTED, ApplicationStatusesType::APPROVED, ApplicationStatusesType::DATA_ACCESSIBLE]
                        )
                    ) {
                        $actions['can_assign'] = true;
                    }
                    if ($statusId ==  ApplicationStatusesType::UNDER_REVIEW) {
                        $actions['can_make_decision'] = true;
                        $actions['view_details'] = false;
                    }
                    if ($statusId == ApplicationStatusesType::NEW_DEMAND  && !$isEligible) {
                         $actions['eligibility_can_accept'] = true;
                    }
                }
                break;

            case 'ROLE_RESEARCHER':
                $actions['view_details'] = true;
                if ($isOwner) {
                    // Peut modifier si NEW_DEMAND+draft OU INSTRUCTION+draft
                    if ($statusId === ApplicationStatusesType::NEW_DEMAND && $isDraft) {
                        $actions['can_edit'] = true;
                        $actions['view_details'] = false;
                        $actions['edit_reason'] = 'new_demand_draft';
                    }
                    if ($statusId === ApplicationStatusesType::INSTRUCTION && $isDraft) {
                        $actions['can_edit'] = true;
                        $actions['view_details'] = false;
                        $actions['edit_reason'] = 'instruction_draft';
                    }
                    if ($statusId === ApplicationStatusesType::INQUIRY_REQUESTED) {
                        $actions['can_edit'] = true;
                        $actions['view_details'] = false;
                        $actions['edit_reason'] = 'instruction_inquiry_requested';
                    }
                }

                break;

            case 'ROLE_OPERATOR':
                // OPERATOR : Peut évaluer selon les trackers, on exclut l'intervenant qui initié l'application
                if (!$isOwner) {
                    if ($statusId === ApplicationStatusesType::INSTRUCTION && $isDraft) {
                        $actions['view_details'] = true;
                    }
                    if (in_array(
                        $statusId,
                        [ApplicationStatusesType::UNDER_REVIEW, ApplicationStatusesType::INQUIRY_REQUESTED]
                    )) {
                        $isEvaluated = $this->applicationService->hasEvaluationData($userProfile, $application);
                        $actions['can_evaluate'] = $isEvaluated ? false : true;
                        $actions['view_details'] = false;
                    }
                    if ($statusId === ApplicationStatusesType::DATA_ACCESSIBLE) {
                        $actions['can_transmit_data'] = true;
                        $actions['view_details'] = true;
                    }
                    $actions['can_resolve'] = true;
                }
                break;
        }

        return $actions;
    }

    /**
     * Récupère une liste pour l'utilisateur connecté
     */
    public function getApplicationsForCurrentUser(User $user): array
    {
        $queryBuilder = $this->createQueryBuilder('app')
            ->leftJoin('app.applicationStatus', 's')
            ->leftJoin('app.cohortDatabase', 'db')
            ->leftJoin('app.themes', 't')
            ->leftJoin('app.researcher', 'userProfile')
            ->addSelect('s', 'db', 't')
            ->where('userProfile.user = :user')
            ->setParameter('user', $user)
            ->orderBy('app.createdAt', 'DESC');

        $results = $queryBuilder->getQuery()->getArrayResult();

        // (Optionnel) enrichir les résultats comme avant
        return array_map(function ($app) {
            return [
                'id' => $app['id'],
                'reference' => $app['reference'],
                'title' => $app['title'],
                'createdAt' => $app['createdAt'],
                'status' => $app['status']['name'] ?? null,
                'themes' => array_map(fn($t) => $t['name'], $app['themes'] ?? []),
                'database' => $app['cohortDatabase']['name'] ?? null,
            ];
        }, $results);
    }


    /**
     *  Récupère les détails de la demande
     * @param int $id
     * @return array
     */
    public function getApplicationDetails(int $id): array
    {
        $queryBuilder = $this->createQueryBuilder('application')
            ->leftJoin('application.publications', 'publication')
            ->leftJoin('application.themes', 'theme')
            ->leftJoin('application.dataCategories', 'dataCategorie', 'WITH', 'dataCategorie.isArchived != :is_archived')
            ->leftJoin('application.cohortDatabase', 'database')
            ->leftJoin('publication.type', 'publicationType')
            ->leftJoin('publication.user', 'user')
            ->leftJoin('publication.documents', 'doc')
            ->leftJoin('application.researcher', 'researcher')
            ->leftJoin('researcher.user', 'researcherUser')
            ->andWhere('application.id = :id')
            ->setParameter('is_archived', true)
            ->setParameter('id', $id)
            ->addSelect(
                'publication',
                'publicationType',
                'partial user.{id, firstname, lastname}',
                'partial researcherUser.{id, firstname, lastname,orcidNumber, position, institution, phoneNumber,laboratory, address, email}',
                'partial theme.{id, name}',
                'partial dataCategorie.{id, name}',
                'partial database.{id, name}',
                'partial doc.{id, filename, originFileName, context}',
            )
            ->orderBy('publication.createdAt', 'DESC');

        $results = $queryBuilder->getQuery()->getArrayResult();

        if (empty($results)) {
            return [];
        }

        $publications = $results[0]['publications'];
        $acronym = $results[0]['acronym'];
        $title = $results[0]['title'];
        $appCreatedAt = $results[0]['createdAt'];
        // Récupération des thèmes et des types de catégories
        $themes = !empty($results[0]['themes']) ? array_column($results[0]['themes'], 'id') : [];
        $databases = !empty($results[0]['cohortDatabase']) ? [$results[0]['cohortDatabase']['id']] : [];
        $dataCategories = !empty($results[0]['dataCategories']) ? array_column($results[0]['dataCategories'], 'id') : [];

        // Séparer les publications réponses au formulaire et les commentaires

        $commentsByReference = [];
        $responsePublications = [];

        // Étape 1 : collecter les commentaires
        foreach ($publications as $publication) {
            $typeId = $publication['type']['id'] ?? null;
            $reference = $publication['reference'] ?? null;

            if ($typeId === 1 && $reference) { // type 'comment'
                $commentsByReference[$reference][] = [
                    'id' => $publication['id'],
                    'isResolved' => $publication['isResolved'],
                    'status' => $publication['status'] ?? 'sent',
                    'createdBy' => [
                        'id' => $publication['user']['id'] ?? null,
                        'name' => isset($publication['user'])
                            ? $publication['user']['firstname'] . ' ' . $publication['user']['lastname']
                            : null,
                    ],
                    'content' => $publication['fieldValue'],
                    'createdAt' => isset($publication['createdAt']) ? $publication['createdAt']->format(\DateTime::ATOM) : null,
                ];
            }
        }

        // Étape 2 : Trier les commentaires du plus ancien au plus récent 
        foreach ($commentsByReference as $key => $comments) {
           $commentsTried = $this->sortCommentsByDate($comments);
            $commentsByReference[$key] = $commentsTried; 
        }

        // Étape 3 : construire les publications de type réponse
        foreach ($publications as $publication) {
            $typeId = $publication['type']['id'] ?? null;
            $reference = $publication['reference'] ?? null;

            if ($typeId !== 1) { // pas un commentaire
                $publicationEntry = [
                    'reference' => $reference,
                    'fieldValue' => $publication['fieldValue'] ?? null,
                    'fieldType' => $publication['fieldType'] ?? null,
                    'createdAt' => isset($publication['createdAt']) ? $publication['createdAt']->format(\DateTime::ATOM) : null,
                    'comments' => $commentsByReference[$reference] ?? [],
                ];
                // Récupération des documents existants
                if ($reference === 'variables_interest_file') {
                    $files = [];
                    $documents = $publication['documents'] ?? [];


                    foreach ($documents as $document) {
                        $context = $document['context'];
                        $filePath = $this->documentService->getDocumentPath($context, $document['filename']);
                        $files[] = [
                            'id' => $document['id'],
                            'fileName' => $document['filename'] ?? null,
                            'filePath' => $filePath,
                            'fileOrigin' =>  $document['originFileName'],
                        ];
                    }

                    $publicationEntry['documents'] = $files;
                }

                $responsePublications[] = $publicationEntry;
            }
        }
   

        // Étape 4 : ajouter les attributs venant des tables autres que la table Publication
        $responsePublications[] = $this->buildStaticField('choice_data_base', $databases, 'select', $appCreatedAt, $commentsByReference);
        $responsePublications[] = $this->buildStaticField('title_acronym', $acronym, 'text', $appCreatedAt, $commentsByReference);
        $responsePublications[] = $this->buildStaticField('title_complet', $title, 'text', $appCreatedAt, $commentsByReference);
        $responsePublications[] = $this->buildStaticField('project_theme', $themes, 'select', $appCreatedAt, $commentsByReference);
        $responsePublications[] = $this->buildStaticField('variables_interest_input', $dataCategories, 'select', $appCreatedAt, $commentsByReference);

        return $responsePublications;
    }

    private function buildStaticField(
        string $reference,
        mixed $value,
        string $type,
        \DateTimeInterface|string|null $createdAt,
        array $commentsByReference = []
    ): array {
        return [
            'reference' => $reference,
            'fieldValue' => $value,
            'fieldType' => $type,
            'createdAt' => $createdAt instanceof \DateTimeInterface ? $createdAt->format(\DateTime::ATOM) : $createdAt,
            'comments' => $commentsByReference[$reference] ?? [],
        ];
    }

       /**
     * Tri des commentaires ascendant
     *
     * @param array $comments
     * @return array
     */
    public function sortCommentsByDate(array $comments): array
    {
        usort($comments, function($commentA, $commentB) {
            $dateCommentA = strtotime($commentA['createdAt']);
            $dateCommentB = strtotime($commentB['createdAt']);

            if ($dateCommentA == $dateCommentB) {
                return 0;
            }
            
            return ($dateCommentA > $dateCommentB) ? 1 : -1;
        });

        return $comments;
    }

}