<?php

namespace App\State\Provider;

use App\Entity\User;
use App\Service\GlobalService;
use Symfony\Component\Yaml\Yaml;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\DataCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;

class DemandProvider implements ProviderInterface
{

    public function __construct(
        private EntityManagerInterface $em,
        private RequestStack $requestStack,
        private ParameterBagInterface $parameters,
        private TranslatorInterface $translator,
        private GlobalService $globalService
    ) {}
    /**
     * Cette méthode sera appelée par API Platform
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $result = [];
        $request = $this->requestStack->getCurrentRequest();
        $operationName = $operation->getName();

        // Traitement pour chaque opération
        switch ($operationName) {
            case 'transform-json':
                $result = $this->transformJson($request);
                break;

            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "status" => Response::HTTP_NOT_FOUND,
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }

        return $result;
    }

    /**
     * ajouter des données à un fichier json
     */
    public function transformJson(Request $request): JsonResponse
    {
        try {
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // récupérer le userId depuis la requête
            $userId = $request->query->getInt('userId');
            if (!$userId) {
                return new JsonResponse(['error' => 'userId est obligatoire'], JsonResponse::HTTP_BAD_REQUEST);
            }

            // charger les fichiers JSON et YAML
            $jsonFile = $this->parameters->get('app.json_file_path');
            $yamlFile = $this->parameters->get('app.yaml_file_path');

            if (!file_exists($jsonFile) || !file_exists($yamlFile)) {
                return new JsonResponse(['error' => 'JSON ou YAML n\'existe pas'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            // lire le fichier JSON
            $jsonData = json_decode(file_get_contents($jsonFile), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse(['error' => 'format JSON invalid'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            // lire le fichier YAML
            $mappings = Yaml::parseFile($yamlFile);
            if (!$mappings) {
                return new JsonResponse(['error' => 'format YAML invalid'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            // récupérer les données de l'utilisateur depuis la table user
            $user = $this->em->getRepository(User::class)->find($userId);
            if (!$user) {
                return new JsonResponse(['error' => $this->translator->trans('global.user_not_found')], JsonResponse::HTTP_NOT_FOUND);
            }

            // convertir l'utilisateur en tableau pour faciliter l'accès aux champs
            $userData = [
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'adress' => $user->getAddress(),
                'phoneNumber' => $user->getPhoneNumber(),
                'function' => $user->getPosition(),
                'email' => $user->getEmail(),
                'institution' => $user->getInstitution(),
                'laboratory' => $user->getLaboratory(),
                'orcidNumber' => $user->getOrcidNumber(),
            ];

            // fonction récursive pour parcourir le JSON et ajouter les valeurs
            $jsonData = $this->updateJsonWithValues($jsonData, $mappings, $userData, $userId);

            // retourner le JSON modifié
            return new JsonResponse($jsonData);
        } catch (\Exception $e) {
            // gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Cette fonction permet de mettre à jour le json avec les valeurs liés à la base de données
     * @param array $json 
     * @param array $mappings 
     * @param array $userData 
     * @param int $userId 
     *
     * @return array
     */
    private function updateJsonWithValues(array &$json, array $mappings, array $userData, int $userId): array
    {
        foreach ($json as &$value) {
            if (is_array($value)) {
                // parcourir récursivement les tableaux
                $value = $this->updateJsonWithValues($value, $mappings, $userData, $userId);
            }
        }

        // vérifier si l'objet courant a un key reference et correspond à un mapping
        if (isset($json['reference']) && isset($mappings[$json['reference']])) {
            $mapping = $mappings[$json['reference']];
            $fieldName = $mapping['name'] ?? null;
            $tableName = $mapping['nameTable'] ?? null;
            $defaultValue = $mapping['defaultValue'] ?? null;

            if ($defaultValue != null) {
                // cas où defaultValue n'existe pas dans la base de donnée.
                $json['defaultValue'] = $defaultValue;
            } elseif ($tableName === 'User') {
                // cas où nameTable est User : récupérer la valeur depuis userData
                // condition spécifique pour récupérer depuis le tableau $userData,
                // qui contenir des informations spécifiques à un utilisateur donné
                if (is_string($fieldName) && isset($userData[$fieldName])) {
                    $json['defaultValue'] = $userData[$fieldName];
                } else {
                    $json['defaultValue'] = null; // Valeur par défaut si le champ n'existe pas
                }
            } else {
                // cas où nameTable est autre (par exemple, DataCategory)
                $entityClass = $tableName ? "App\\Entity\\" . $tableName : null;
                $repository = $tableName ? $this->em->getRepository($entityClass) : null;
                if ($tableName === 'DataCategory') {
                     /** @var \App\Repository\DataCategoryRepository $repository */
                    $records = $repository->getDataCategoryCompactList([]);
                 }elseif ($tableName === 'Database') {
                    /** @var \App\Repository\DatabaseRepository $repository */
                    $records = $repository->getDatabaseCompactList(false);
                }elseif ($tableName === 'Theme') {
                       /** @var \App\Repository\ThemeRepository $repository */
                    $records = $repository->getDataThemeCompactList([]);
                }elseif ($tableName === 'Institution') {
                     /** @var \App\Repository\InstitutionRepository $repository */
                    $records = $repository->getInstitutionsList();
                }else {
                    $records = $tableName ? $repository->findAll() : null;
                }
                if (!empty($records)) {
                    if (is_array($fieldName)) {
                        // cas où name est un tableau (par exemple, [id, name])
                        $json['options'] = [];
                        foreach ($records as $record) {
                            $option = [];
                            foreach ($fieldName as $field) {
                                $getter = 'get' . ucfirst($field);
                                if($field == "id"){
                                    $option["value"] = is_array($record) ? ($record['id'] ?? null) : (method_exists($record, $getter) ? $record->$getter() : null);;
                                } elseif($field == "name"){
                                    $option["label"] = is_array($record) ? ($record['name'] ?? null) : (method_exists($record, $getter) ? $record->$getter() : null);
                                }
                            }
                            $json['options'][] = $option;
                        }
                    } else {
                        // cas où name est une chaîne (par exemple, value)
                        $json['defaultValue'] = [];
                        $getter = 'get' . ucfirst($fieldName);
                        foreach ($records as $record) {
                            $json['defaultValue'][] = method_exists($record, $getter) ? $record->$getter() : null;
                        }
                    }
                } else {
                     // valeur par défaut si aucun enregistrement n'est trouvé
                    if (is_array($fieldName)) {
                        $json['options'] = null;
                    } else {
                        $json['defaultValue'] = null;
                    }
                }
            }
        }

        return $json;
    }
}