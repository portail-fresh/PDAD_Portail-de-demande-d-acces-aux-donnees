<?php
namespace App\EventListener;

use DateTime;
use DateTimeZone;
use DateTimeImmutable;
use Doctrine\ORM\Events;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\Persistence\Event\LifecycleEventArgs;

class TimestampableListener implements EventSubscriber
{
     private DateTimeZone $timezone;
    public function __construct(string $timeZone)
    {
        $this->timezone = new DateTimeZone($timeZone);
    }
    public function getSubscribedEvents(): array
    {
        return [
            Events::prePersist,
            Events::preUpdate,
        ];
    }

    public function prePersist(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();

        if (method_exists($entity, 'setCreatedAt') && method_exists($entity, 'setUpdatedAt')) {
            $now = new DateTimeImmutable('now', $this->timezone);
            $entity->setCreatedAt($now);
            $entity->setUpdatedAt($now);
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if (method_exists($entity, 'setUpdatedAt')) {
            $now = new DateTimeImmutable('now', $this->timezone);
            $entity->setUpdatedAt($now);
        }
    }
}
