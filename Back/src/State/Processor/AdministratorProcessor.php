<?php

namespace App\State\Processor;



use App\Enum\UserRoleEnum;
use App\Service\UserService;
use App\Service\CohortService;
use App\Repository\UserRepository;
use ApiPlatform\Metadata\Operation;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;



final class AdministratorProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly UserRepository          $userRepository,
        private readonly UserService             $userService,
        private readonly CohortService           $cohortService,
        private readonly EntityManagerInterface  $entityManager,
        private readonly ParameterBagInterface   $parameters,
        private readonly NotificationService     $notificationService,
        private readonly TranslatorInterface     $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'edit-administrator':
                return $this->handleEditAdministratorRequest($request, $requestData);

            case 'archive-administrator':
                return $this->archiveAdministrator($request);


            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }
    }


    /**
     * Traite l'enregistrement ou la mise à jour d'un administrateur à partir des données fournies.
     */
    public function handleEditAdministratorRequest(Request $request, array $requestData): JsonResponse
    {
        try {

            // Vérification des champs requis
            $requiredFields = ['email', 'firstname', 'lastname'];
            $missingFields = array_filter($requiredFields, fn($key) => empty($requestData[$key]));
            if (!empty($missingFields)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.required_data_missing') . implode(', ', $missingFields)
                ], Response::HTTP_BAD_REQUEST);
            }

            // Liste des clés autorisées
            $allowedKeys = ['firstname', 'lastname', 'email', 'cohortIds'];
            $invalidKeys = array_diff(array_keys($requestData), $allowedKeys);
            if (!empty($invalidKeys)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.invalid_keys') . implode(', ', $invalidKeys)
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération ou création de l'utilisateur
            $id = $request->query->get('id') ? intval($request->query->get('id')) : null;
            if ($id) { //Modification
                $user = $this->userRepository->find($id);
                $existingUser = $this->userRepository->findOneBy(['email' => $requestData['email']]);
                if ($existingUser && $existingUser->getId() !== $user->getId()) {
                    throw new \LogicException($this->translator->trans('global.email_exists'));
                }

                if (!$user) {
                    return new JsonResponse([
                        'message' => $this->translator->trans('global.user_not_found')
                    ], Response::HTTP_NOT_FOUND);
                }
                // Mise à jour des champs utilisateur
                foreach (['firstname', 'lastname', 'email'] as $field) {
                    if (!empty($requestData[$field])) {
                        $setter = 'set' . ucfirst($field);
                        $user->$setter($requestData[$field]);
                    }
                }
            } else {
                // Ajout nouveau utilisateur
                $requestData['role'] = UserRoleEnum::ROLE_ADMIN;
                try {
                    $result = $this->userService->createUserWithRole($requestData);
                    $user = $result['user'];
                } catch (\RuntimeException $e) {
                    return new JsonResponse(
                        ['message' => $e->getMessage()],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                $user->setIsArchived(false); //if l'ustisateur existe déja mais desarchivé
            }
            $this->userService->addRoleToUser($user, UserRoleEnum::ROLE_ADMIN->value);

            // Attribution aux cohortes si précisé (Assign cohorts to admin)
            if (isset($requestData['cohortIds']) && is_array($requestData['cohortIds'])) {
                // Appel au service cohort  pour utiliser la fonction d'assignement des cohorts à un admin
                $this->cohortService->assignCohortsToAdmin($user, $requestData['cohortIds'], !$id);
            } else {
                if (!$id && !$user->isActive()) // new utilisateur; on envoie pas un utilisateur existé déja mais desacrchivé
                {
                    $adminProfile = UserRoleEnum::ROLE_ADMIN;
                    //envoie d'email
                    $activationLink = sprintf(
                        '%s?token=%s',
                        $this->parameters->get('app.user_verification_url'),
                        $user->getResetToken()
                    );
                    $dataMessage = [
                        '$firstname' => $user->getFirstName(),
                        '$lastname' => $user->getLastname(),
                        '$enProfile' => $adminProfile->getLabels()['en'],
                        '$frProfile' => $adminProfile->getLabels()['fr'],
                        '$link' => $activationLink,
                    ];
                    $this->notificationService->sendNotificationEmail($user->getEmail(), 2, $dataMessage, null, null);
                }
            }
            $this->entityManager->flush();

            $message = $id ? $this->translator->trans('administrator.edit_administrator.administrator_updated') :  $this->translator->trans('administrator.edit_administrator.administrator_created');
            $statusCode = $id ? Response::HTTP_OK : Response::HTTP_CREATED;

            return new JsonResponse([
                'message' => $message
            ], $statusCode);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Archivage administrateur si pas de demandes actives liées et il n`est pas le seul membre d'une cohorte
     */
    public function archiveAdministrator(Request $request): JsonResponse
    {
        try {
            // Récupération identifiant utilisateur à partir des paramètres de la requête
            $userId = $request->get('id');

            if ($userId === null) {
                // Vérification si ID est fourni
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('param_missing.user_id')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Récupération de l'utilisateur à partir de son ID
            $user = $this->userRepository->find($userId);

            if ($user === null) {
                // L'utilisateur n`existe pas dans la base de données
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('global.user_not_found')],
                    Response::HTTP_NOT_FOUND
                );
            }


            // Archiver tous les user profiles avec le role ADMIN de cet utilisateur
            foreach ($user->getUserProfiles() as $userProfile) {
                if ($userProfile->getRole() ==  UserRoleEnum::ROLE_ADMIN) {
                    $userProfile->setIsArchived(true);
                    $this->entityManager->persist($userProfile);
                }
            }
            $this->entityManager->flush();
            $this->userService->syncUserRoleWithProfiles($user, 'ROLE_ADMIN', true);

            $this->entityManager->flush();

            // Retour de la réponse de succès
            return new JsonResponse(
                ['message' =>  $this->translator->trans('administrator.archive_administrator')],
                Response::HTTP_OK
            );
        } catch (\Exception $ex) {
            // Gestion des exceptions
            return new JsonResponse(
                ["message" => $this->translator->trans('administrator.archive_administrator_error') . $ex->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
