<?php

namespace App\State\Processor;

use App\Entity\Theme;
use App\Entity\Cohort;
use App\Service\GlobalService;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\ThemeRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ThemeProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly GlobalService $globalService,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly ThemeRepository $themeRepository,
        private TranslatorInterface $translator
    )
    {
    }


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'upsert-theme':
                return $this->editTheme($request, $requestData ?? []);
            case 'delete-theme':
                return $this->deleteTheme($request);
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
     * Traite l'enregistrement ou l'édition d'un nouveau théme.
     */

    public function editTheme(Request $request, array $requestData): JsonResponse
    {
        // Vérifie le token d'authentification
        $authResponse = $this->globalService->verifyToken();
        if ($authResponse !== null) {
            return $authResponse;
        }

        // Récupère l'utilisateur connecté
        $currentUser = $this->security->getUser();
        if (!$currentUser) {
            return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
        }

        // Récupère ou crée theme
        $id = $request->query->get('id') ?? null;

        if ($id) {
            $theme = $this->entityManager->getRepository(Theme::class)->find($id);
            if (!$theme) {
                return new JsonResponse([
                    'message' => $this->translator->trans('theme.theme_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

        } else {
            $theme = new Theme();
        }

        // Mise à jour des champs de base
        $theme->setName($requestData['name'] ?? $theme->getName());
        $theme->setDescription($requestData['description'] ?? $theme->getDescription());

        if (isset($requestData['cohortId'])) {
            $cohorte = $this->entityManager->getRepository(Cohort::class)->find($requestData['cohortId']);
            if (!$cohorte) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.cohort_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

            $theme->setCohort($cohorte);
        }

        // Enregistrement
        $this->entityManager->persist($theme);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => $id ? $this->translator->trans('theme.upsert_theme.theme_updated') : $this->translator->trans('theme.upsert_theme.theme_created'),
        ], Response::HTTP_OK);
    }

    /**
     * supprimer theme si pas de cohort liées
     */
    public function deleteTheme(Request $request): JsonResponse
    {
        try {
            
            // Vérifie le token d'authentification
            $authResponse = $this->globalService->verifyToken();
            if ($authResponse !== null) {
                return $authResponse;
            }

            // Récupère l'utilisateur connecté
            $currentUser = $this->security->getUser();
            if (!$currentUser) {
                return new JsonResponse(['message' => $this->translator->trans('global.user_unauthorized')], Response::HTTP_UNAUTHORIZED);
            }
            // Récupérer l'ID du theme
            $themeId = $request->get('id');

            if ($themeId === null) {
                // Vérification si l'ID est fourni
                return new JsonResponse(
                    ['message' => $this->translator->trans('theme.theme_id_required')],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Vérification de l'existence de l'entité
            $theme = $this->entityManager->getRepository(Theme::class)->find($themeId);
            if (!$theme) {
                return new JsonResponse([
                    'message' => $this->translator->trans('theme.theme_not_found'),
                ], Response::HTTP_NOT_FOUND);
            }

            // Archiver avec vérification si le thème est n'est pas attribué à une demande
            $hasRelatedApplication = $this->themeRepository->hasRelatedApplication($theme->getId());
            if($hasRelatedApplication) {
                return new JsonResponse(
                    ['message' =>  $this->translator->trans('theme.block_archive_theme')],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $theme->setIsArchived(true);
            $this->entityManager->flush();
            return new JsonResponse(["message" => $this->translator->trans('theme.delete_theme')], Response::HTTP_OK);
        } catch (\Exception $e) {
            // Gérer les exceptions et retourner une réponse d'erreur générique
            return new JsonResponse(
                ["message" => $this->translator->trans('global.error_occurred') . $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

    }
}
