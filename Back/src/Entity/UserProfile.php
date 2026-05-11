<?php

namespace App\Entity;

use App\Enum\UserRoleEnum;
use App\Repository\UserProfileRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Traits\TimestampableTrait;

#[ORM\Entity(repositoryClass: UserProfileRepository::class)]
class UserProfile
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'userProfiles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(enumType: UserRoleEnum::class)]
    private ?UserRoleEnum $role = null;

    #[ORM\ManyToOne(inversedBy: 'userProfiles')]
    private ?Cohort $cohort = null;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'senderProfile')]
    private Collection $messages;

    /**
     * @var Collection<int, Application>
     */
    #[ORM\OneToMany(targetEntity: Application::class, mappedBy: 'researcher')]
    private Collection $applications;

    /**
     * @var Collection<int, Activity>
     */
    #[ORM\OneToMany(targetEntity: Activity::class, mappedBy: 'createdBy')]
    private Collection $createdByActivities;

    /**
     * @var Collection<int, CommitteeUserProfile>
     */
    #[ORM\OneToMany(targetEntity: CommitteeUserProfile::class, mappedBy: 'userProfile')]
    private Collection $committeeUserProfiles;

    /**
     * @var Collection<int, ActivityUserProfile>
     */
    #[ORM\OneToMany(targetEntity: ActivityUserProfile::class, mappedBy: 'affectedTo')]
    private Collection $activityUserProfiles;

    #[ORM\Column(nullable: true, options: ['default' => false])]
    private ?bool $isArchived = false;

    /**
     * @var Collection<int, UserProfileMessage>
     */
    #[ORM\OneToMany(targetEntity: UserProfileMessage::class, mappedBy: 'receiverProfile')]
    private Collection $userProfileMessages;


    public function __construct()
    {
        $this->messages = new ArrayCollection();
        $this->applications = new ArrayCollection();
        $this->createdByActivities = new ArrayCollection();
        $this->committeeUserProfiles = new ArrayCollection();
        $this->activityUserProfiles = new ArrayCollection();
        $this->userProfileMessages = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getRole(): ?UserRoleEnum
    {
        return $this->role;
    }

    public function setRole(UserRoleEnum $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getCohort(): ?Cohort
    {
        return $this->cohort;
    }

    public function setCohort(?Cohort $cohort): static
    {
        $this->cohort = $cohort;

        return $this;
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): static
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setSenderProfile($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getSenderProfile() === $this) {
                $message->setSenderProfile(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Application>
     */
    public function getApplications(): Collection
    {
        return $this->applications;
    }

    public function addApplication(Application $application): static
    {
        if (!$this->applications->contains($application)) {
            $this->applications->add($application);
            $application->setResearcher($this);
        }

        return $this;
    }

    public function removeApplication(Application $application): static
    {
        if ($this->applications->removeElement($application)) {
            // set the owning side to null (unless already changed)
            if ($application->getResearcher() === $this) {
                $application->setResearcher(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Activity>
     */
    public function getCreatedByActivities(): Collection
    {
        return $this->createdByActivities;
    }

    public function addActivity(Activity $createdByActivity): static
    {
        if (!$this->createdByActivities->contains($createdByActivity)) {
            $this->createdByActivities->add($createdByActivity);
            $createdByActivity->setCreatedBy($this);
        }

        return $this;
    }

    public function removeActivity(Activity $createdByActivity): static
    {
        if ($this->createdByActivities->removeElement($createdByActivity)) {
            // set the owning side to null (unless already changed)
            if ($createdByActivity->getCreatedBy() === $this) {
                $createdByActivity->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CommitteeUserProfile>
     */
    public function getCommitteeUserProfiles(): Collection
    {
        return $this->committeeUserProfiles;
    }

    public function addCommitteeUserProfile(CommitteeUserProfile $committeeUserProfile): static
    {
        if (!$this->committeeUserProfiles->contains($committeeUserProfile)) {
            $this->committeeUserProfiles->add($committeeUserProfile);
            $committeeUserProfile->setUserProfile($this);
        }

        return $this;
    }

    public function removeCommitteeUserProfile(CommitteeUserProfile $committeeUserProfile): static
    {
        if ($this->committeeUserProfiles->removeElement($committeeUserProfile)) {
            // set the owning side to null (unless already changed)
            if ($committeeUserProfile->getUserProfile() === $this) {
                $committeeUserProfile->setUserProfile(null);
            }
        }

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
            $activityUserProfile->setAffectedTo($this);
        }

        return $this;
    }

    public function removeActivityUserProfile(ActivityUserProfile $activityUserProfile): static
    {
        if ($this->activityUserProfiles->removeElement($activityUserProfile)) {
            // set the owning side to null (unless already changed)
            if ($activityUserProfile->getAffectedTo() === $this) {
                $activityUserProfile->setAffectedTo(null);
            }
        }

        return $this;
    }

    public function isArchived(): ?bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(?bool $isArchived): static
    {
        $this->isArchived = $isArchived;

        return $this;
    }

    /**
     * @return Collection<int, UserProfileMessage>
     */
    public function getUserProfileMessages(): Collection
    {
        return $this->userProfileMessages;
    }

    public function addUserProfileMessage(UserProfileMessage $userProfileMessage): static
    {
        if (!$this->userProfileMessages->contains($userProfileMessage)) {
            $this->userProfileMessages->add($userProfileMessage);
            $userProfileMessage->setReceiverProfile($this);
        }

        return $this;
    }

    public function removeUserProfileMessage(UserProfileMessage $userProfileMessage): static
    {
        if ($this->userProfileMessages->removeElement($userProfileMessage)) {
            // set the owning side to null (unless already changed)
            if ($userProfileMessage->getReceiverProfile() === $this) {
                $userProfileMessage->setReceiverProfile(null);
            }
        }

        return $this;
    }
}
