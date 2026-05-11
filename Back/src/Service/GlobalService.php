<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;


class GlobalService
{

    private JWTEncoderInterface $jwtEncoder;
    private EntityManagerInterface $em;
    private RequestStack $requestStack;
    private Security $security;

    public function __construct(
        JWTEncoderInterface $jwtEncoder,
        EntityManagerInterface $em,
        RequestStack $requestStack,
        Security $security
    ) {
        $this->jwtEncoder = $jwtEncoder;
        $this->em = $em;
        $this->requestStack = $requestStack;
        $this->security = $security;
    }

    public function verifyToken(): ?JsonResponse
    {
        $request = $this->requestStack->getCurrentRequest();
        $token = $request->headers->get('Authorization');
        $authUser = $this->getAuthUser(); // Récupérer l'utilisateur authentifié

        if (!$token || !$authUser) {
            return new JsonResponse(
                [
                    "message" => "Authentification requise."
                ],
                Response::HTTP_UNAUTHORIZED // 401 Unauthorized
            );
        }

        $verification = $this->verifyUser($token); // Vérifier l'utilisateur à partir du token
        if (!$verification['verify']) {
            return new JsonResponse(
                [
                    "message" => "Utilisateur non trouvé."
                ],
                Response::HTTP_UNAUTHORIZED // 401 Unauthorized
            );
        }

        $user = $verification['user'];
        /** @var User $authUser */
        if ($user->getId() !== $authUser->getId()) { // Vérifier si l'utilisateur authentifié est le même que celui du token
            return new JsonResponse(
                [
                    "message" => "Accès interdit ..."
                ],
                Response::HTTP_FORBIDDEN
            );
        }

        return null; // Si tout est bon, retourner null (aucune erreur)
    }

    public function verifyUser($token): array
    {
        // Décoder le token pour obtenir les données de l'utilisateur
        $userData = $this->jwtEncoder->decode(substr($token, 7)); // Retirer 'Bearer ' du token

        // Trouver l'utilisateur par email
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $userData['username']]);

        // Retourner le résultat de la vérification
        return ['verify' => (bool)$user, 'user' => $user ?: ''];
    }

    public function getAuthUser(): ?UserInterface
    {
        return $this->security->getUser();
    }
}