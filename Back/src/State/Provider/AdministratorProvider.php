<?php

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Enum\UserRoleEnum;
use App\Repository\UserRepository;
use App\Service\GlobalService;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;


final class AdministratorProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack                  $requestStack,
        private readonly Security                      $security,
        private readonly GlobalService                 $globalService,
        private readonly UserRepository       $userRepository,
        private TranslatorInterface $translator
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Traitement pour chaque opération
        switch ($operation->getName()) {
            case 'administrators-list':
                return $this->provideAdministrators($request);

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


    /**
     * API pour fournir la liste des administrateurs.
     * Peut retourner une version compacte ou paginée/détaillée selon les paramètres fournis.
     */
    public function provideAdministrators($request): JsonResponse
    {
        try {

            // Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Déterminer si on retourne une liste compacte ou détaillée
            $isCompact = $request->query->get('compact') === 'true';

            if ($isCompact) {
                // Liste simplifiée d'administrateurs (ex: pour select)
                $administrators =  $this->userRepository->getUsersByRoleCompactList(UserRoleEnum::ROLE_ADMIN->value);
            } else {
                // Construire un tableau des paramètres
                $parameters = [
                    'direction' => $request->get('direction', 'DESC'),
                    'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                    'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                    'orderBy' => $request->get('orderBy', 'createdAt'),
                    'search' => $request->get('search', []),
                    'role' => UserRoleEnum::ROLE_ADMIN
                ];

                // Liste d'administrateurs paginée/détaillée
                $administrators = $this->userRepository->getUsersByRole($parameters);
            }

            // Retourner les informations des administrateurs sous forme de réponse JSON
            return new JsonResponse($administrators, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
