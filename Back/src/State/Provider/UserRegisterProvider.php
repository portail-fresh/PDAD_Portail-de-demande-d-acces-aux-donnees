<?php

namespace App\State\Provider;

use App\Entity\User;
use ApiPlatform\Metadata\Operation;
use App\Service\NotificationService;
use ApiPlatform\State\ProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class UserRegisterProvider implements ProviderInterface
{

    public function __construct(
        private RequestStack            $requestStack,
        private EntityManagerInterface  $entityManager,
        private JWTTokenManagerInterface    $jwtManagerInterface,
        private readonly ParameterBagInterface $parameters,
        private NotificationService         $notificationService,
        private TranslatorInterface $translator


    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();
        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'user-account-activation':
                return $this->AccountActivation($request);

            case 'user-email-validate':
                return $this->validateEmail($request);

            case 'create-new-token':
                return $this->createNewToken($request);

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
     * Cette fonction permet l'activation du compte user
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function AccountActivation(Request  $request): JsonResponse
    {
        try {
            // Récupère le token
            $token = $request->query->get('token');

            if (!$token) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.missed_token')
                ], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->entityManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);


            // Décode le token JWT pour récupérer les données de l'utilisateur
            if (!$user) {
                // Si l'utilisateur n'est pas trouvé dans la base de données, renvoie une réponse d'erreur 404 (Utilisateur non trouvé)
                return new JsonResponse(['message' =>  $this->translator->trans('global.user_not_found')], Response::HTTP_NOT_FOUND);
            }

            // Vérifier si le temps est écoulé
            if ($user->getTokenResetPasswordExpireAt() < new \DateTimeImmutable()) {
                return new JsonResponse(['message' => $this->translator->trans('global.expired_token')], Response::HTTP_BAD_REQUEST);
            }

            $user->setIsActive(true);
            $user->setResetToken(null);
            $user->setTokenResetPasswordExpireAt(null);

           $this->entityManager->persist($user);
            $this->entityManager->flush();
            return new JsonResponse(['message' => $this->translator->trans('global.account_activated')], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Cette fonction permet la validation du compte user par email
     * @param Request $request
     * @return JsonResponse
     */
    public function validateEmail(Request $request): JsonResponse
    {
        try {
            // Récupère le token
            $token = $request->get('token');
            if (!$token) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.missed_validation_token')
                ], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->entityManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);

            // Décode le token JWT pour récupérer les données de l'utilisateur
            if (!$user) {
                // Si l'utilisateur n'est pas trouvé dans la base de données, renvoie une réponse d'erreur 404 (Utilisateur non trouvé)
                return new JsonResponse(['message' =>  $this->translator->trans('global.user_not_found')], Response::HTTP_NOT_FOUND);
            }
            // Vérifier si le temps est écoulé
            if ($user->getTokenResetPasswordExpireAt() < new \DateTimeImmutable()) {
                return new JsonResponse(['message' =>  $this->translator->trans('global.expired_token')], Response::HTTP_BAD_REQUEST);
            }

            $user->setEmail($user->getTemporaryEmail());
            $user->setResetToken(null);
            $user->setTemporaryEmail(null);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
            return new JsonResponse([
                'token' => $this->jwtManagerInterface->create($user),
                'message' => $this->translator->trans('global.email_validated')
            ], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Cette fonction permet la création d'un nouveau token
     * @param Request $request 
     * @return JsonResponse
     */
    public function createNewToken(Request  $request): JsonResponse
    {
        try {
            // Récupère le token
            $email = $request->query->get('email');

            if (!$email) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.missed_token')
                ], Response::HTTP_BAD_REQUEST);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('param_invalid.invalid_email')
                ], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);


            // Décode le token JWT pour récupérer les données de l'utilisateur
            if (!$user) {
                // Si l'utilisateur n'est pas trouvé dans la base de données, renvoie une réponse d'erreur 404 (Utilisateur non trouvé)
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_found')], Response::HTTP_NOT_FOUND);
            }

            if ($user->getTokenResetPasswordExpireAt() > new \DateTimeImmutable()) {
                return new JsonResponse(['message' =>  $this->translator->trans('global.already_has_valid_token')], Response::HTTP_BAD_REQUEST);
            }
            // Générer un token unique pour la réinitialisation du mot de passe
            $token = bin2hex(random_bytes(32));
            // Enregistrer le token et sa date d'expiration dans l'utilisateur
            $user->setResetToken($token);
            // Définir une date d'expiration pour le token (48 heures)

            $expiresAt = new \DateTime('+48 hour');
            $immutableDateTime = \DateTimeImmutable::createFromMutable($expiresAt);
            $user->setTokenResetPasswordExpireAt($immutableDateTime);
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $hasAdminRole = false;
            $hasOperatorRole = false;
            $roles = $user->getRoles();

            if (in_array('ROLE_ADMIN', $roles, true)) {
                   $hasAdminRole = true; 
            }
            if (in_array('ROLE_OPERATOR', $roles, true)) {
                   $hasOperatorRole = true;
            }
            if ($hasAdminRole || $hasOperatorRole) {
                $activationLink = sprintf(
                 '%s?token=%s',
                  $this->parameters->get('app.user_verification_url'),
                  $user->getResetToken()
                );
            } else {
                $activationLink = sprintf(
                  '%s?token=%s',
                   $this->parameters->get('app.activation_account'),
                   $user->getResetToken()
                );
            }

            $dataMessage = [
                '$firstname' => $user->getFirstName(),
                '$lastname' => $user->getLastname(),
                '$link' => $activationLink,
            ];
            $this->notificationService->sendNotificationEmail($user->getEmail(), 11, $dataMessage, null, null);
            return new JsonResponse([
                'message' => $this->translator->trans('global.sent_token')
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
