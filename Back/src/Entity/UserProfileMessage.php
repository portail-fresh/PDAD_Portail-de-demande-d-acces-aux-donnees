<?php

namespace App\Entity;

use App\Repository\UserProfileMessageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserProfileMessageRepository::class)]
class UserProfileMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


    #[ORM\Column(nullable: true)]
    private ?bool $seen = null;

    #[ORM\ManyToOne(inversedBy: 'userProfileMessages')]
    private ?Message $message = null;

    #[ORM\ManyToOne(inversedBy: 'userProfileMessages')]
    private ?UserProfile $receiverProfile = null;

    #[ORM\ManyToOne(inversedBy: 'userProfileMessages')]
    private ?Application $application = null;

    public function getId(): ?int
    {
        return $this->id;
    }


    public function isSeen(): ?bool
    {
        return $this->seen;
    }

    public function setSeen(?bool $seen): static
    {
        $this->seen = $seen;

        return $this;
    }

    public function getMessage(): ?Message
    {
        return $this->message;
    }

    public function setMessage(?Message $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getReceiverProfile(): ?UserProfile
    {
        return $this->receiverProfile;
    }

    public function setReceiverProfile(?UserProfile $receiverProfile): static
    {
        $this->receiverProfile = $receiverProfile;

        return $this;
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
}
