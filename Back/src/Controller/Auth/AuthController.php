<?php
namespace App\Controller\Auth;

use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[AsController]
class AuthController  extends AbstractController
{
    public function __construct(
        private UserRepository              $userRepository,
        private JWTTokenManagerInterface    $jwtManagerInterface,
        private UserPasswordHasherInterface $passwordHasher,
        private TranslatorInterface         $translator
    ) {}

    #[Route('/', name: 'app_home')]
    public function index()
    {
    return $this->json([
            'message' => 'API is running'
    ]);}
    
    /**
     * Cette fonction vérifie les identifiants de l'utilisateur et retourne un token JWT en cas de succès.
     */
    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            $email = $data['email'] ?? null;
            $password = $data['password'] ?? null;

            if (!$email || !$password) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('auth.login.email_password_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $user = $this->userRepository->findOneBy(['email' => $email]);

            if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('auth.login.invalid_credentials')],
                    Response::HTTP_UNAUTHORIZED
                );
            }

            //Vérifier si l'utilisateur a validé son compte
            if (!$user->isActive()) {
                return new JsonResponse(
                    ['message' => $this->translator->trans('auth.login.account_not_active')],
                    Response::HTTP_FORBIDDEN
                );
            }

            $token = $this->jwtManagerInterface->create($user);

            return new JsonResponse(['token' => $token]);
        } catch (\Exception $e) {
            return new JsonResponse(
                [
                    'message' => $e->getMessage()
                ],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

}
