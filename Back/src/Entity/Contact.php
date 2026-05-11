<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Repository\ContactRepository;
use App\State\Processor\ContactProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ApiResource(
    operations: [
    new Post(
            uriTemplate: '/contact/add',
            formats: ['json'],
            openapi: new Operation(
                summary: "Ajout contact",
                description: "Cette opération permet  l ajout de contact et son envoie par email.",
                  requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'firstName' => [
                                        'type' => 'string',
                                        'description' => 'Prénom de l\utilisateur.',
                                    ],
                                       'lastName' => [
                                        'type' => 'string',
                                        'description' => 'Nom de l\utilisateur.',
                                    ],
                                    'email' => [
                                        'type' => 'string',
                                        'format' => 'email',
                                        'description' => 'Email de l\'utilisateur.',
                                    ],
                                    'subject' => [
                                        'type' => 'string',
                                        'description' => 'Sujet.',
                                    ],
                                    'content' => [
                                        'type' => 'string',
                                        'description' => 'Contenu de l email.',
                                    ],
                                    'captchaToken' => [
                                        'type' => 'string',
                                        'description' => 'Token généré par Cloudflare Turnstile (captcha).',
                                    ],
                                ],
                                'required' => ['email', 'subject', 'firstName', 'lastName', 'content', 'captchaToken'],
                            ],
                        ],
                    ])
                )
            ),
            deserialize: false,
            input: false,
            name: 'add-contact',
            processor: ContactProcessor::class
        ),
    ]
)]
#[ORM\Entity(repositoryClass: ContactRepository::class)]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $content = null;

    #[ORM\ManyToOne(inversedBy: 'contacts')]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    private ?string $lastName = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

        return $this;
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

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }
}
