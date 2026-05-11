<?php

namespace App\Entity;

use App\Repository\ActivityUserProfileRepository;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Traits\TimestampableTrait;

#[ORM\Entity(repositoryClass: ActivityUserProfileRepository::class)]
class ActivityUserProfile
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'activityUserProfiles')]
    private ?Activity $activity = null;

    #[ORM\ManyToOne(inversedBy: 'activityUserProfiles')]
    private ?UserProfile $affectedTo = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getActivity(): ?Activity
    {
        return $this->activity;
    }

    public function setActivity(?Activity $activity): static
    {
        $this->activity = $activity;

        return $this;
    }

    public function getAffectedTo(): ?UserProfile
    {
        return $this->affectedTo;
    }

    public function setAffectedTo(?UserProfile $affectedTo): static
    {
        $this->affectedTo = $affectedTo;

        return $this;
    }
}
