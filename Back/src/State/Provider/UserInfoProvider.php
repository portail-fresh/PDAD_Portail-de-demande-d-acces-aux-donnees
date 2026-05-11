<?php

namespace App\State\Provider;

use App\Entity\User;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Enum\UserRoleEnum;
use App\Repository\UserProfileRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;


final class UserInfoProvider implements ProviderInterface
{

    public function __construct(
        private RequestStack                    $requestStack,
        private JWTEncoderInterface             $jwtEncoder,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserProfileRepository $userProfileRepository,
        private readonly TranslatorInterface    $translator

    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'get-user-infos':
                return $this->provideUserInfos();
            case 'check-token':
                return $this->checkToken($request);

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
     * Cette méthode permet la récupération des infos utilisateur
     * @return JsonResponse
     */
    public function provideUserInfos(): JsonResponse
    {
        try {
            // Vérifier que l'email est présent dans les données de la requête
            $request = $this->requestStack->getCurrentRequest();
            // Récupère le token JWT depuis les en-têtes de la requête
            $token = $request->headers->get('Authorization');

            if (!$token) {
                // Si le token n'est pas présent (utilisateur non authentifié), renvoie une réponse d'erreur 401 (Non autorisé)
                return new JsonResponse(
                    ['status' => Response::HTTP_UNAUTHORIZED, 'message' => $this->translator->trans('global.authentication_required')],
                    Response::HTTP_UNAUTHORIZED
                );
            }

            // Décode le token JWT pour récupérer les données de l'utilisateur
            $userData = $this->jwtEncoder->decode(substr($token, 7)); // Retire le préfixe 'Bearer ' du token

            // Recherche l'utilisateur en fonction de l'email extrait du token
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $userData['username']]);

            if (!$user) {
                // Si l'utilisateur n'est pas trouvé dans la base de données, renvoie une réponse d'erreur 404 (Utilisateur non trouvé)
                return new JsonResponse([
                    'message' => $this->translator->trans('global.user_not_found')],
                     Response::HTTP_NOT_FOUND);
            }

            // Récupérer les rôles de l'utilisateur et les rôles disponibles
            $roles = $user->getRoles() ?? null;
            // Récupérer le nom complet de l'utilisateur
            $firstName =  $user->getFirstname() ?? null;
            $lastName =  $user->getLastname() ?? null;
            $isActiveAdmin = $this->userProfileRepository->hasActiveProfileInActiveCohort($user->getId(), UserRoleEnum::ROLE_ADMIN->value);
            $data = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'firstname' => $firstName,
                'lastname' => $lastName,
                'roles' => $roles,
                'isActiveAdmin' => $isActiveAdmin,
            ];

            if ($position = $user->getPosition()) {
                $data['position'] = $position;
            }
            if ($institution = $user->getInstitution()) {
                $data['institution'] = $institution;
            }
            if ($laboratory = $user->getLaboratory()) {
                $data['laboratory'] = $laboratory;
            }
            if ($orcidNumber = $user->getOrcidNumber()) {
                $data['orcidNumber'] = $orcidNumber;
            }
            if ($phoneNumber = $user->getPhoneNumber()) {
                $data['phoneNumber'] = $phoneNumber;
            }
            if ($address = $user->getAddress()) {
                $data['address'] = $address;
            }
            if ($user->getAffiliatedStructureUsers()) {
                $data['affiliatedStructureIds'] = [];
                foreach ($user->getAffiliatedStructureUsers() as $affiliatedStructureUser) {
                    $affiliatedStructure = $affiliatedStructureUser->getAffiliatedStructure();
                    $data['affiliatedStructureIds'][] = ["id" => $affiliatedStructure->getId(), "designation" => $affiliatedStructure->getDesignation()];
                }
            }
            // Récuperer les user Profile
            if ($user->getUserProfiles()) {
                $data['userProfile'] = [];
                foreach ($user->getUserProfiles() as $profileUser) {
                    // Retourner que les profils actifs
                    if($profileUser->isArchived() !== true) {
                    $data['userProfile'][] = ["id" => $profileUser->getId(), "cohort" => $profileUser->getCohort()?->getId(), "role" => $profileUser->getRole()];
                    }
                }
            }

            return new JsonResponse($data, Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    
    /**
     * Cette méthode permet la vérification du token
     * @param Request $request
     * @return JsonResponse
     */
    public function checkToken(Request $request): JsonResponse
    {
         try {
            $token = $request->get('token');
             if (!$token) {
                // Si le token n'est pas présent (utilisateur non authentifié), renvoie une réponse d'erreur 401 (Non autorisé)
                return new JsonResponse(
                    ['status' => Response::HTTP_UNAUTHORIZED, 'message' => $this->translator->trans('global.authentication_required')],
                    Response::HTTP_UNAUTHORIZED
                );
            }
            // Récupérer le nouveau mot de passe des données de la requête
            // Rechercher l'utilisateur par le token de réinitialisation
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['resetToken' => $token]);

            if (!$user) {
                // Si l'utilisateur n'est pas trouvé dans la base de données, renvoie une réponse d'erreur 404 (Utilisateur non trouvé)
                return new JsonResponse(['status' => Response::HTTP_NOT_FOUND, 'message' => $this->translator->trans('global.user_not_found')], Response::HTTP_NOT_FOUND);
            }
            $expired = false;
            $expireAt = $user->getTokenResetPasswordExpireAt();
            // Vérifier si le temps est écoulé
            if ( !$expireAt || $expireAt < new \DateTimeImmutable()) {
                $expired = true;
            }

             return new JsonResponse(['expired' => $expired], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $this->translator->trans('global.server_error') . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}