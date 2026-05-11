<?php

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\ThemeRepository;
use App\Service\GlobalService;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;


final class ThemeProvider implements ProviderInterface
{


    public function __construct(
        private readonly RequestStack           $requestStack,
        private readonly Security               $security,
        private readonly GlobalService          $globalService,
        private readonly ThemeRepository        $themeRepository,
        private readonly TranslatorInterface    $translator
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);



        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'themes-list':
                return $this->provideThemes($request);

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
     * Cette métode permet de récupérer la liste des thèmes détaillé ou compacte
     * @param Request $request [explicite description]
     * @return JsonResponse
     */
    public function provideThemes(Request $request): JsonResponse
    {
        try {

            //Vérifier le token d'authentification de l'utilisateur
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse; // Returner erreur lorsque le token est invalide
            }

            // 1. Récupérer l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_not_authenticated')], Response::HTTP_UNAUTHORIZED);
            }

            // Déterminer si on retourne une liste compacte ou détaillée
            $isCompact = $request->query->get('compact') === 'true';
            $cohortId = $request->get('cohortId') ?? null;
            $params = [
                "cohortId" => $cohortId,
                "databaseId" =>   $request->get('databaseId') ?? null
            ];

            if ($isCompact) {
                // Liste simplifiée d'administrateurs (ex: pour select)
                $themes =  $this->themeRepository->getDataThemeCompactList($params);
            } else {


                // Construire un tableau des parametres
                $parameters = [
                    'currentUser' => $currentUser,
                    'cohortId' => $cohortId,
                    'direction' => $request->get('direction', 'DESC'),
                    'nbPage' => $request->get('nbPage') ? (int)$request->get('nbPage') : null,
                    'pagination' => filter_var($request->query->get('pagination', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'itemsPerPage' => $request->get('itemsPerPage') ? (int)$request->get('itemsPerPage') : null,
                    'orderBy' => $request->get('orderBy', 'createdAt'),
                    'search' => $request->get('search', []),
                ];


                $themes = $this->themeRepository->getThemeList($parameters);
            }

            // Retourner les informations des demandes sous forme de réponse JSON
            return new JsonResponse($themes, Response::HTTP_OK);
        } catch (Exception $e) {
            // Gestion des erreurs : en cas d'exception, retourner un message d'erreur
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
