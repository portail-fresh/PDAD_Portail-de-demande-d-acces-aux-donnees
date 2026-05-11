<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\MessageRepository;
use App\State\Processor\MessageProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;


#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/message/resolve-notification',
            openapi: new Operation(
                summary: 'Résoudre les notifications d’un message',
                description: 'Cette opération permet de marquer comme résolues toutes les notifications liées à un message ou une notification spécifique selon l’identifiant du profil.',
                parameters: [
                    new Parameter(
                        name: 'profileId',
                        in: 'query',
                        description: 'Identifiant du profil',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                    new Parameter(
                        name: 'applicationId',
                        in: 'query',
                        description: 'Identifiant de la demande',
                        required: false,
                        schema: ['type' => 'integer']
                    ),
                ]
            ),
            input: false,
            deserialize: false,
            name: 'resolve-message-notifications',
            processor: MessageProcessor::class
        ),
    ]
)]
#[ORM\Entity(repositoryClass: MessageRepository::class)]
class Message
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    private ?Application $application = null;

    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'message')]
    private Collection $documents;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    private ?UserProfile $senderProfile = null;

    #[ORM\ManyToOne(inversedBy: 'messages')]
    private ?User $sender = null;

    /**
     * @var Collection<int, UserProfileMessage>
     */
    #[ORM\OneToMany(targetEntity: UserProfileMessage::class, mappedBy: 'message')]
    private Collection $userProfileMessages;


    public function __construct()
    {
        $this->documents = new ArrayCollection();
        $this->userProfileMessages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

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

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setMessage($this);
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        if ($this->documents->removeElement($document)) {
            // set the owning side to null (unless already changed)
            if ($document->getMessage() === $this) {
                $document->setMessage(null);
            }
        }

        return $this;
    }

    public function getSenderProfile(): ?UserProfile
    {
        return $this->senderProfile;
    }

    public function setSenderProfile(?UserProfile $senderProfile): static
    {
        $this->senderProfile = $senderProfile;

        return $this;
    }

    public function getSender(): ?User
    {
        return $this->sender;
    }

    public function setSender(?User $sender): static
    {
        $this->sender = $sender;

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
            $userProfileMessage->setMessage($this);
        }

        return $this;
    }

    public function removeUserProfileMessage(UserProfileMessage $userProfileMessage): static
    {
        if ($this->userProfileMessages->removeElement($userProfileMessage)) {
            // set the owning side to null (unless already changed)
            if ($userProfileMessage->getMessage() === $this) {
                $userProfileMessage->setMessage(null);
            }
        }

        return $this;
    }

}
