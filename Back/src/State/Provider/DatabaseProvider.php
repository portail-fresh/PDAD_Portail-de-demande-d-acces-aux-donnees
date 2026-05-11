<?php

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Enum\UserRoleEnum;
use App\Repository\DatabaseRepository;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\SecurityBundle\Security;
use App\Service\GlobalService;
use Symfony\Contracts\Translation\TranslatorInterface;


final class DatabaseProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack           $requestStack,
        private readonly DatabaseRepository     $databaseRepository,
        private readonly GlobalService          $globalService,
        private readonly TranslatorInterface    $translator,
        private readonly Security               $security
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Traitement pour chaque opération
        switch ($operation->getName()) {
            case 'database-list':
                return $this->provideDatabases($request);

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
     * Cette méthode permet de récupérer la liste des bases de données détaillés ou allégée selon le paramètre isCompact
     * @param Request $request
     * @return JsonResponse
     */
    public function provideDatabases(Request $request):JsonResponse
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
                if (in_array(UserRoleEnum::ROLE_SUPERADMIN->value, $currentUser->getRoles(), true)) { $isArchived = true; } else {$isArchived = false; }
                // Liste simplifiée des bases de données (ex: pour select)
                $databases = $this->databaseRepository->getDatabaseCompactList($isArchived);
            } else {
                // Construire un tableau des parametres
                $parameters = [
                    'currentUser' => null,
                    'direction' => $request->get('direction', 'DESC'),
                    'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                    'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                    'orderBy' => $request->get('orderBy', 'createdAt'),
                    'search' => $request->get('search', []),
                ];

                $databases = $this->databaseRepository->getDatabaseList($parameters);
            }

            // Retourner les informations des base de données  sous forme de réponse JSON
            return new JsonResponse($databases, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
