<?php

namespace App\State\Processor;

use App\Service\GlobalService;
use ApiPlatform\Metadata\Operation;
use App\Entity\AffiliatedStructure;
use App\Service\NotificationService;
use App\Entity\AffiliatedStructureUser;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\UserRepository;
use App\Service\ValidatorService;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class UpdateAccountProcessor implements ProcessorInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private RequestStack                $requestStack,
        private EntityManagerInterface      $entityManager,
        private NotificationService         $notificationService,
        private   readonly Security         $security,
        private GlobalService               $globalService,
        private JWTTokenManagerInterface    $jwtManagerInterface,
        private readonly ParameterBagInterface $parameters,
        private readonly ValidatorService        $validatorService,
        private UserRepository       $userRepository,
        private TranslatorInterface         $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'update-account':
                return $this->updateAccount($requestData);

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
     * Mise à jour compte
     *
     * @param array $requestData
     * @return JsonResponse
     */
    public function updateAccount(array $requestData): JsonResponse
    {
        try {

            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            $user = $this->security->getUser();
            if (!$user) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }

            $fields = [
                'firstname',
                'lastname',
                'position',
                'phoneNumber',
                'institution',
                'laboratory',
                'orcidNumber',
                'address',
            ];
            if (array_key_exists('firstname', $requestData) && $requestData['firstname'] !== null) {
                $firstName = $requestData['firstname'];
                // Vérification de la non contenance des caractères spéciaux pour nom et prénom à l'exception du (-)
                $this->validatorService->validateField($firstName, $this->translator->trans('fields.firstName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
            }
            if (array_key_exists('lastname', $requestData) && $requestData['lastname'] !== null) {
                $lastName = $requestData['lastname'];
                $this->validatorService->validateField($lastName, $this->translator->trans('fields.lastName'), [
                    'no_special_chars' => true,
                    'minLength' => 2,
                    'maxLength' => 50,
                ]);
            }
            foreach ($fields as $field) {
                if (array_key_exists($field, $requestData) && $requestData[$field] !== null) {
                    $setter = 'set' . ucfirst($field);
                    if (method_exists($user, $setter)) {
                        $user->$setter($requestData[$field]);
                    }
                }
            }

            // Vérifier le format de l'email
            $email = $this->getValidField($requestData, 'email');
            $updateMail =false;
            if (isset($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('param_invalid.invalid_email')
                ], Response::HTTP_BAD_REQUEST);
            }

            /** @var \App\Entity\User $user */
            if ($email === null) { $email = $user->getEmail(); }
            if ($email && ($email != $user->getEmail())) {
                $existingUser = $this->userRepository->findByEmailTemporaryEmail($email, $user->getId());
                if ($existingUser) {
                    return new JsonResponse(['status' => 'error', 'message' => $this->translator->trans('global.email_exists')], Response::HTTP_CONFLICT);
                }
        
                $user->setTemporaryEmail($email);
                $token = bin2hex(random_bytes(32));
                $expiresAt = new \DateTime('+48 hour');
                $immutableDateTime = \DateTimeImmutable::createFromMutable($expiresAt);
                $user->setTokenResetPasswordExpireAt($immutableDateTime);

                // Enregistrer le token et sa date d'expiration dans l'utilisateur
                $user->setResetToken($token);
                if ($email != $user->getEmail()) { $updateMail = true; } 
                $activationLink = sprintf('%s?token=%s', $this->parameters->get('app.validate_new_email'), $token);
                $dataMessage = [
                    '$firstname' => $user->getFirstName(),
                    '$lastname' => $user->getLastname(),
                    '$email' => $user->getEmail(),
                    '$link' => $activationLink,
                ];
            } else {
                $dataMessage = [
                    '$firstname' => $user->getFirstName(),
                    '$lastname' => $user->getLastname(),
                    '$email' => $user->getEmail(),
                ];
            }
            $this->notificationService->sendNotificationEmail($email, 8, $dataMessage, null, $updateMail);
            if ($password = $this->getValidField($requestData, 'password')) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            }

            // On supprime toujours les anciennes affiliations
            foreach ($user->getAffiliatedStructureUsers() as $oldAffiliation) {
                $this->entityManager->remove($oldAffiliation);
            }

            $affiliatedStructureIds = $requestData['affiliatedStructureIds'] ?? [];

            foreach ($affiliatedStructureIds as $affiliatedStructureId) {
                $affiliatedStructure = $this->entityManager->getRepository(AffiliatedStructure::class)->find($affiliatedStructureId);
                if ($affiliatedStructure) {
                    $affiliatedStructureUser = new AffiliatedStructureUser();
                    $affiliatedStructureUser->setUser($user);
                    $affiliatedStructureUser->setAffiliatedStructure($affiliatedStructure);
                    $this->entityManager->persist($affiliatedStructureUser);
                }
            }

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return new JsonResponse([
                'token' => $password ? $this->jwtManagerInterface->create($user) : null,
                'status' => 'success',
                'message' => $this->translator->trans('global.update_success'),
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
    }

    private function getValidField(array $data, string $field): ?string
    {
        return isset($data[$field]) && trim($data[$field]) !== '' ? $data[$field] : null;
    }
}
