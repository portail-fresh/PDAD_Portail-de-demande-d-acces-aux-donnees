<?php

namespace App\State\Provider;

use Symfony\Component\HttpFoundation\JsonResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use App\Service\GlobalService;
use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\DBAL\Exception;
use App\Repository\ApplicationStatusRepository;
use Symfony\Contracts\Translation\TranslatorInterface;


class ApplicationStatusProvider implements ProviderInterface
{
    private Security $security;
    private ApplicationStatusRepository $applicationStatusRepository;
    private GlobalService  $globalService;
    private TranslatorInterface   $translator;
    private RequestStack   $requestStack;


    public function __construct(
        Security $security,
        ApplicationStatusRepository $applicationStatusRepository,
        GlobalService $globalService,
        TranslatorInterface   $translator,
        RequestStack   $requestStack,
    )
    {
        $this->applicationStatusRepository = $applicationStatusRepository;
        $this->security = $security;
        $this->globalService = $globalService;
        $this->translator = $translator;
        $this->requestStack = $requestStack;
    }

    /**
     * Cette méthode sera appelée par API Platform
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $result = [];
        $operationName = $operation->getName();
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Traitement pour chaque opération
        switch ($operationName) {

            case 'status-list':
                $result = $this->provideApplicationStatus($request);
                break;

            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }

        return $result;
    }

    /**
     * Liste des status
     */
    public function provideApplicationStatus(Request $request): JsonResponse
    {
        try {

            // Vérification du token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }
            // Récupération de langue
            $locale = $request->headers->get('accept-language') ?? 'fr';

            // Appel au repository pour récupérer tous les status
            $list = $this->applicationStatusRepository->getStatusList($locale);

            // Retourner les informations des status sous forme de réponse JSON
            return new JsonResponse($list, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
