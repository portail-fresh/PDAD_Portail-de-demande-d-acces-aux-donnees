<?php

namespace App\State\Processor;

use App\Entity\User;
use ApiPlatform\Metadata\Operation;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Config\Definition\Exception\Exception;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

final class PasswordProcessor implements ProcessorInterface
{

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private RequestStack $requestStack,
        private EntityManagerInterface $entityManager,
        private ParameterBagInterface $parameters,
        private NotificationService $notificationService,
        private TranslatorInterface $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {
            case 'password-reset-request':
                return $this->handlePasswordResetRequest($requestData);

            case 'password-change':
                return $this->handlePasswordChangeRequest($requestData);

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
     * Traite la demande de réinitialisation du mot de passe en générant un token et en l'associant à l'utilisateur.
     */
    public function handlePasswordResetRequest(array $requestData): JsonResponse
    {
        try {
            // Check if required data is present
            if (!isset($requestData['email'])) {
                // Return an error response with 400 Bad Request status code
                return new JsonResponse([
                    'message' => $this->translator->trans('global.required_data_missing')
                ], Response::HTTP_BAD_REQUEST);
            }
            // Récupérer l'email à partir des données de la requête
            $email = $requestData['email'];
            // Rechercher l'utilisateur par email dans la base de données
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

            // Vérifier si l'utilisateur existe
            if (!$user) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_found')], Response::HTTP_NOT_FOUND);
            }

            // Générer un token unique pour la réinitialisation du mot de passe
            $token = bin2hex(random_bytes(32));

            // Enregistrer le token et sa date d'expiration dans l'utilisateur
            $user->setResetToken($token);
            // Définir une date d'expiration pour le token (2 heures)

            $expiresAt = new \DateTime('+2 hour');
            $immutableDateTime = \DateTimeImmutable::createFromMutable($expiresAt);
            $user->setTokenResetPasswordExpireAt($immutableDateTime);
            // Sauvegarder les modifications de l'utilisateur dans la base de données
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            //envoie d'email
            $passwordResetLink = sprintf(
                '%s?token=%s&reset=true',
                $this->parameters->get('app.user_verification_url'),
                $user->getResetToken()
            );
            $dataMessage = [
                '$firstname' => $user->getFirstName(),
                '$lastname' => $user->getLastname(),
                '$link' => $passwordResetLink,
            ];
            $this->notificationService->sendNotificationEmail($user->getEmail(), 9, $dataMessage, null ,null);

            // Retourner une réponse JSON indiquant que l'email a été envoyé avec succès
            return new JsonResponse([
                'token' => $token,
                'message' => $this->translator->trans('password.password_reset_request'),
            ], Response::HTTP_OK);
        } catch (Exception $e) {
            // En cas d'erreur, retourner une réponse JSON avec le message d'erreur.
            return new JsonResponse(
                ['message' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

    }

    /*
    * Traite la demande de changement de mot de passe à l'aide d'un token de réinitialisation.
    */
    private function handlePasswordChangeRequest(array $requestData): JsonResponse
    {
        try {
            // Obtenir le token de réinitialisation du mot de passe à partir de la requête
            $token = $requestData['tokenResetPassword'];
            // Récupérer le nouveau mot de passe des données de la requête
            $password = $requestData['password'];
            // Rechercher l'utilisateur par le token de réinitialisation
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);
            // Vérifier si l'utilisateur existe
            if (!$user) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_found')],Response::HTTP_NOT_FOUND);
            }
            // Vérifier si les 2 heures sont écoulées
            if ($user->getTokenResetPasswordExpireAt() < new \DateTimeImmutable()) {
                return new JsonResponse(['message' => $this->translator->trans('global.expired_token')], Response::HTTP_BAD_REQUEST);
            }
            // Mettre à jour le mot de passe de l'utilisateur
            $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);
            $user->setIsActive(true);
            // Supprimer le token de réinitialisation après utilisation
            $user->setResetToken(null);
            $user->setTokenResetPasswordExpireAt(null);

            // Sauvegarder les modifications de l'utilisateur dans la base de données
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            // Retourner une réponse JSON indiquant que le mot de passe a été changé avec succès
            return new JsonResponse(
                ['message' => $this->translator->trans('password.password_change')],Response::HTTP_OK
            );
        } catch (\Exception $e) {
            // En cas d'erreur, retourner une réponse JSON avec le message d'erreur.
            return new JsonResponse(
                ['message' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
