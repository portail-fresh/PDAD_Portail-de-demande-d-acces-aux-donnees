<?php
namespace App\EventListener;

use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class LanguageListener implements EventSubscriberInterface
{
    public function __construct(private string $defaultLocale = 'fr') {}
    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => ['onKernelRequest', 100], // priorité haute
        ];
    }
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $locale = $request->headers->get('Accept-Language', $this->defaultLocale);
        $request->setLocale($locale);
    }
}
