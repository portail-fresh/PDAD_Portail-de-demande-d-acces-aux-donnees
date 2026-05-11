<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Repository\ActivityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'activities')]
    private ?Application $application = null;

    /**
     * @var Collection<int, ActivityDetails>
     */
    #[ORM\OneToMany(targetEntity: ActivityDetails::class, mappedBy: 'activity',  cascade: ['persist', 'remove'])]
    private Collection $activityDetails;

    /**
     * @var Collection<int, Committee>
     */
    #[ORM\ManyToMany(targetEntity: Committee::class, inversedBy: 'activities')]
    private Collection $committees;

    #[ORM\ManyToOne(inversedBy: 'activities')]
    private ?Tracker $tracker = null;

    #[ORM\ManyToOne(cascade: ['persist'], inversedBy: 'createdByActivities')]
    private ?UserProfile $createdBy = null;

    /**
     * @var Collection<int, ActivityUserProfile>
     */
    #[ORM\OneToMany(targetEntity: ActivityUserProfile::class, mappedBy: 'activity')]
    private Collection $activityUserProfiles;

    public function __construct()
    {
        $this->activityDetails = new ArrayCollection();
        $this->committees = new ArrayCollection();
        $this->activityUserProfiles = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getApplication(): ?Application
    {
        return $this->application;
    }

    public function setApplication(?Application $application): static
    {
        $this->application = $application;

        return $this;
    }

    /**
     * @return Collection<int, ActivityDetails>
     */
    public function getActivityDetails(): Collection
    {
        return $this->activityDetails;
    }

    public function addActivityDetail(ActivityDetails $activityDetail): static
    {
        if (!$this->activityDetails->contains($activityDetail)) {
            $this->activityDetails->add($activityDetail);
            $activityDetail->setActivity($this);
        }

        return $this;
    }

    public function removeActivityDetail(ActivityDetails $activityDetail): static
    {
        if ($this->activityDetails->removeElement($activityDetail)) {
            // set the owning side to null (unless already changed)
            if ($activityDetail->getActivity() === $this) {
                $activityDetail->setActivity(null);
            }
        }

        return $this;
    }

    public function getCommittees(): Collection
    {
        return $this->committees;
    }
    public function addCommittee(Committee $committee): static
    {
        if (!$this->committees->contains($committee)) {
            $this->committees->add($committee);
            $committee->addActivity($this); // synchronisation
        }

        return $this;
    }

    public function removeCommittee(Committee $committee): static
    {
        if ($this->committees->removeElement($committee)) {
            $committee->removeActivity($this); // synchronisation
        }

        return $this;
    }

    public function getTracker(): ?Tracker
    {
        return $this->tracker;
    }

    public function setTracker(?Tracker $tracker): static
    {
        $this->tracker = $tracker;

        return $this;
    }

    public function getCreatedBy(): ?UserProfile
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?UserProfile $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    /**
     * @return Collection<int, ActivityUserProfile>
     */
    public function getActivityUserProfiles(): Collection
    {
        return $this->activityUserProfiles;
    }

    public function addActivityUserProfile(ActivityUserProfile $activityUserProfile): static
    {
        if (!$this->activityUserProfiles->contains($activityUserProfile)) {
            $this->activityUserProfiles->add($activityUserProfile);
            $activityUserProfile->setActivity($this);
        }

        return $this;
    }

    public function removeActivityUserProfile(ActivityUserProfile $activityUserProfile): static
    {
        if ($this->activityUserProfiles->removeElement($activityUserProfile)) {
            // set the owning side to null (unless already changed)
            if ($activityUserProfile->getActivity() === $this) {
                $activityUserProfile->setActivity(null);
            }
        }

        return $this;
    }


}
