<?php

namespace App\State\Processor;

use App\Entity\User;
use App\Enum\UserRoleEnum;
use App\Service\UserService;
use ApiPlatform\Metadata\Operation;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;




final class UserRegisterProcessor implements ProcessorInterface
{

    public function __construct(
        private RequestStack                $requestStack,
        private EntityManagerInterface      $entityManager,
        private readonly ParameterBagInterface  $parameters,
        private NotificationService $notificationService,
        private UserService $userService,
        private TranslatorInterface $translator

    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'user-register':
                return $this->handleUserRegistrationRequest($requestData);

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
    }

    /*
     * Traite l'enregistrement d'un nouvel chercheur à partir des données fournies.
     */
    public function handleUserRegistrationRequest(array $requestData): JsonResponse
    {
        try {
            // Ajouter un nouvel utilisateur via Appel au service
            $result = $this->userService->createUserWithRole($requestData,true);

            /** @var User $user */
            $user = $result['user'];
            $this->entityManager->flush();

            if ($result['isNew']) {
                //envoie d'email
                $activationLink = sprintf(
                    '%s?token=%s',
                    $this->parameters->get('app.activation_account'),
                    $user->getResetToken()
                );
                $researcherProfile = UserRoleEnum::ROLE_RESEARCHER;
                $dataMessage = [
                    '$firstname' => $user->getFirstName(),
                    '$lastname' => $user->getLastname(),
                    '$enProfile' => $researcherProfile->getLabels()['en'],
                    '$frProfile' => $researcherProfile->getLabels()['fr'],
                    '$link' => $activationLink,
                ];
                $this->notificationService->sendNotificationEmail($user->getEmail(), 2, $dataMessage, null ,false);
            }

            return new JsonResponse([
                'message' => $this->translator->trans('user_register')
            ], Response::HTTP_CREATED);
        } catch (\RuntimeException $e) {
            return new JsonResponse([
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
