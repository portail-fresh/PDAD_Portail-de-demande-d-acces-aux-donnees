<?php
namespace App\EventListener;


use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Contracts\Translation\TranslatorInterface;


class ExceptionListener
{
     public function __construct(
        private TranslatorInterface $translator
    ) {}

    public function onKernelException(ExceptionEvent $event): void

    {
        $statusCode = 500;
        $message = $this->translator->trans('global.error_interne');

        // Réponse JSON uniforme
        $response = new JsonResponse([
            'status' => 'error',
            'message' => $message,
        ], $statusCode);

        $event->setResponse($response);
    }
}
