<?php

namespace App\Entity;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\UserRepository;
use App\State\Provider\UserProvider;
use ApiPlatform\Metadata\ApiResource;
use App\Controller\Auth\AuthController;
use ApiPlatform\OpenApi\Model\Operation;
use App\State\Provider\UserInfoProvider;
use App\Entity\Traits\TimestampableTrait;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Processor\PasswordProcessor;
use Doctrine\Common\Collections\Collection;
use App\State\Provider\UserRegisterProvider;
use App\State\Processor\UserRegisterProcessor;
use App\State\Processor\UpdateAccountProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;


#[ApiResource(

    operations: [
        new Post( // Ajout de nouveau utilisateur
            uriTemplate: '/register',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Inscription d’un nouvel utilisateur',
                description: 'Cette opération permet de créer un nouveau compte utilisateur.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'email' => [
                                        'type' => 'string',
                                        'format' => 'email',
                                        'description' => 'Email de l\'utilisateur.',
                                    ],
                                    'firstname' => [
                                        'type' => 'string',
                                        'description' => 'Prénom de l\utilisateur.',
                                    ],
                                    'lastname' => [
                                        'type' => 'string',
                                        'description' => 'Nom de l\utilisateur.',
                                    ],
                                    'password' => [
                                        'type' => 'string',
                                        'description' => 'Mot de passe de l\'utilisateur.',
                                    ],
                                    'position' => [
                                        'type' => 'string',
                                        'description' => 'Fonction .',
                                    ],
                                    'phoneNumber' => [
                                        'type' => 'string',
                                        'description' => 'Numéro de téléphone .',
                                    ],
                                    'institution' => [
                                        'type' => 'string',
                                        'description' => 'Institution .',
                                    ],
                                    'laboratory' => [
                                        'type' => 'string',
                                        'description' => 'Laboratory .',
                                    ],
                                    'orcidNumber' => [
                                        'type' => 'string',
                                        'description' => 'N° ORCID .',
                                    ],
                                    'address' => [
                                        'type' => 'string',
                                        'description' => 'Adresse professionnelle .',
                                    ],
                                ],
                                'required' => ['email', 'firstname', 'lastname', 'password'],
                            ],
                        ],
                    ])
                )
            ),
            deserialize: false,
            name: 'user-register',
            processor: UserRegisterProcessor::class
        ),
        new Post( // Authentification pour obtenir un token JWT
            uriTemplate: '/login',
            formats: ['json'],
            controller: AuthController::class, 
            openapi: new Operation(
                summary: 'Login pour obtenir un jeton JWT',
                description: 'Cette opération permet à l\'utilisateur de se connecter en utilisant ses informations d\'identification (email et mot de passe) afin de recevoir un jeton JWT. Le jeton JWT pourra ensuite être utilisé pour l\'authentification dans les autres requêtes API.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'email' => [
                                        'type' => 'string',
                                        'format' => 'email',
                                        'description' => 'L\'adresse email de l\'utilisateur. Elle doit être au format email valide.'
                                    ],
                                    'password' => [
                                        'type' => 'string',
                                        'description' => 'Le mot de passe de l\'utilisateur.'
                                    ],
                                ],
                                'required' => ['email', 'password']
                            ]
                        ]
                    ])
                )
            ),
            name: 'api_login'
        ),
        new Post( // Demander la réinitialisation du mot de passe par email
            uriTemplate: '/password-reset-request',
            openapi: new Operation(
                summary: 'Demander la réinitialisation du mot de passe par email',
                description: 'Cette opération permet de demander un email pour réinitialiser un mot de passe.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'email' => [
                                        'type' => 'string',
                                        'description' => 'Email de l\'utilisateur pour recevoir un lien de réinitialisation de mot de passe.',
                                        'required' => true,
                                    ],
                                ],
                            ],
                        ],
                    ])
                )
            ),
            deserialize: false,
            name: 'password-reset-request',
            processor: PasswordProcessor::class
        ),
        new Post( // Changer le mot de passe avec un jeton de réinitialisation
            uriTemplate: '/password-change',
            openapi: new Operation(
                summary: 'Changer le mot de passe avec un jeton de réinitialisation',
                description: 'Cette opération permet à un utilisateur de changer son mot de passe en utilisant un jeton de réinitialisation.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'tokenResetPassword' => [
                                        'type' => 'string',
                                        'description' => 'Le jeton de réinitialisation du mot de passe.',
                                        'required' => true,
                                    ],
                                    'password' => [
                                        'type' => 'string',
                                        'description' => 'Le nouveau mot de passe de l\'utilisateur.',
                                        'required' => true,
                                    ],
                                ],
                            ]
                        ]
                    ])
                )
            ),
            deserialize: false,
            name: 'password-change',
            processor: PasswordProcessor::class
        ),
        new Get( // Récupérer les informations d'un utilisateur
            uriTemplate: '/user-infos',
            formats: ['json'],
            openapi: new Operation(
                summary: 'Récupérer les informations d\'un utilisateur',
                description: 'Cette opération permet de récupérer les informations d\'un utilisateur en fonction de son ID.',
            ),
            deserialize: false,
            name: 'get-user-infos', // Utilisation du provider pour récupérer les informations utilisateur
            provider: UserInfoProvider::class
        ),
        new Post( // Modification compte utilisateur
            uriTemplate: '/update-account',
            openapi: new Operation(
                summary: 'Modifier compte utilisateur',
                description: 'Cette opération permet de modifier un compte utilisateur.',
                requestBody: new RequestBody(
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'email' => [
                                        'type' => 'string',
                                        'format' => 'email',
                                        'description' => 'Email de l\'utilisateur.',
                                    ],
                                    'firstname' => [
                                        'type' => 'string',
                                        'description' => 'Prénom de l\utilisateur.',
                                    ],
                                    'lastname' => [
                                        'type' => 'string',
                                        'description' => 'Nom de l\utilisateur.',
                                    ],
                                    'password' => [
                                        'type' => 'string',
                                        'description' => 'Mot de passe de l\'utilisateur.',
                                    ],
                                    'position' => [
                                        'type' => 'string',
                                        'description' => 'Fonction .',
                                    ],
                                    'phoneNumber' => [
                                        'type' => 'string',
                                        'description' => 'Numéro de téléphone .',
                                    ],
                                    'institution' => [
                                        'type' => 'string',
                                        'description' => 'Institution .',
                                    ],
                                    'laboratory' => [
                                        'type' => 'string',
                                        'description' => 'Laboratory .',
                                    ],
                                    'orcidNumber' => [
                                        'type' => 'string',
                                        'description' => 'N° ORCID .',
                                    ],
                                    'address' => [
                                        'type' => 'string',
                                        'description' => 'Adresse professionnelle .',
                                    ],
                                    'affiliatedStructureIds' => [
                                        'type' => 'array',
                                        'items' => ['type' => 'integer'],
                                        'description' => 'Identifiants de structure de rattachement .',
                                    ],
                                ],
                                'required' => ['firstname', 'lastname', 'password'],
                            ],
                        ],
                    ])
                )
            ),
            deserialize: false,
            name: 'update-account',
            processor: UpdateAccountProcessor::class
        ),
        new Get(
            uriTemplate: '/activate',
            openapi: new Operation(
                summary: 'Activation du compte chercheur',
                description: 'Active un compte via un lien envoyé par email.',
                parameters: [
                    [
                        'name' => 'token',
                        'in' => 'query',
                        'required' => true,
                        'schema' => ['type' => 'string'],
                        'description' => 'Token unique d’activation'
                    ]
                ]
            ),
            deserialize: false,
            name: 'user-account-activation',
            provider: UserRegisterProvider::class
        ),

        new Get(
            uriTemplate: '/validate-email',
            openapi: new Operation(
                summary: 'Validation d\'un nouveau email',
                description: 'changer l\'email par un nouveau',
                parameters: [
                    [
                        'name' => 'token',
                        'in' => 'query',
                        'required' => true,
                        'schema' => ['type' => 'string'],
                        'description' => 'Token unique de validation'
                    ]
                ]
            ),
            deserialize: false,
            name: 'user-email-validate',
            provider: UserRegisterProvider::class
        ),

        new Get(
            uriTemplate: '/create-new-token',
            openapi: new Operation(
                summary: 'Création d\'un nouveau token en cas token expiré.',
                description: 'Création d\'un nouveau token en cas token d\'activation de compte expiré.',
                parameters: [
                    [
                        'name' => 'email',
                        'in' => 'query',
                        'required' => true,
                        'schema' => ['type' => 'string'],
                        'description' => 'Email de l\'utilisateur'
                    ]
                ]
            ),
            deserialize: false,
            name: 'create-new-token',
            provider: UserRegisterProvider::class
        ),
        new Get( // Récupérer la liste des utilisateurs
            uriTemplate: '/users/list',
            openapi: new Operation(
                summary: 'Récupérer la liste des utilisateurs',
                description: 'Cette opération permet de récupérer la liste des utilisateurs.',
                parameters: [
                    new \ArrayObject([
                        'name' => 'nbPage',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => 'Numéro de page pour la pagination.'
                        ]
                    ]),
                    new \ArrayObject([
                        'name' => 'itemsPerPage',
                        'in' => 'query',
                        'required' => false,
                        'schema' => [
                            'type' => 'integer',
                            'description' => 'Nombre d’éléments par page.'
                        ]
                    ]),
                    new \ArrayObject([
                        'name' => 'search',
                        'in' => 'query',
                        'style' => 'deepObject',
                        'explode' => true,
                        'schema' => [
                            'type' => 'object',
                            'additionalProperties' => ['type' => 'string'],
                        ],
                        'required' => false,
                        'description' => 'Filtrage par champs spécifiques : firstname, lastname, email, cohortId, role',
                    ]),

                    new \ArrayObject([
                        'name' => 'direction',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'enum' => ['ASC', 'DESC'],
                            'default' => 'ASC'
                        ],
                        'required' => false,
                        'description' => 'Direction du tri par date',
                    ]),
                    new \ArrayObject([
                        'name' => 'orderBy',
                        'in' => 'query',
                        'schema' => [
                            'type' => 'string',
                            'default' => 'createdAt',
                            'enum' => ['id', 'firstname', 'lastname', 'createdAt']
                        ],
                        'required' => false,
                        'description' => 'Direction de tri',
                    ])
                ]
            ),
            deserialize: false,
            security: "is_granted('ROLE_SUPERADMIN')",
            name: 'list-users',
            provider: UserProvider::class
        ),
        new Get( // Récupérer detail user
            uriTemplate: 'users/{id}/detail',
            openapi: new Operation(
                summary: 'Récupérer les détails du user',
                description: 'Cette opération permet de récupérer les détails d’un user.',
            ),
            input: false,
            deserialize: false,
            name: 'user-details',
            provider: UserProvider::class
        ),
        new Get( // Vérifier l'expiration du token
            uriTemplate: '/check-token',
            openapi: new Operation(
                summary: 'Vérifier si token est expiré',
                description: 'Vérifier si token est expiré.',
                parameters: [
                    [
                        'name' => 'token',
                        'in' => 'query',
                        'required' => true,
                        'schema' => ['type' => 'string'],
                        'description' => 'Token à vérifier'
                    ]
                ]
            ),
            deserialize: false,
            name: 'check-token',
            provider: UserInfoProvider::class
        ),


    ]
)]
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $firstname = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $lastname = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resetToken = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $tokenResetPasswordExpireAt = null;

    #[ORM\Column(nullable: true)]
    private ?bool $isActive = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $position;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $phoneNumber;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $institution;
    
    #[ORM\Column(length: 180, nullable: true)]
    private ?string $laboratory;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $orcidNumber;


    #[ORM\Column(length: 255, nullable: true)]
    private ?string $address = null;


    #[ORM\Column(length: 255, nullable: true)]
    private ?string $temporaryEmail = null;

    /**
     * @var Collection<int, UserProfile>
     */
    #[ORM\OneToMany(targetEntity: UserProfile::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $userProfiles;

    /**
     * @var Collection<int, AffiliatedStructureUser>
     */
    #[ORM\OneToMany(targetEntity: AffiliatedStructureUser::class, mappedBy: 'user')]
    private Collection $affiliatedStructureUsers;

    #[ORM\Column(nullable: true)]
    private ?bool $isArchived = null;

    /**
     * @var Collection<int, Publication>
     */
    #[ORM\OneToMany(targetEntity: Publication::class, mappedBy: 'user')]
    private Collection $publications;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'sender')]
    private Collection $messages;

    /**
     * @var Collection<int, Contact>
     */
    #[ORM\OneToMany(targetEntity: Contact::class, mappedBy: 'user')]
    private Collection $contacts;


    public function __construct()
    {
        $this->userProfiles = new ArrayCollection();
        $this->affiliatedStructureUsers = new ArrayCollection();
        $this->publications = new ArrayCollection();
        $this->messages = new ArrayCollection();
        $this->contacts = new ArrayCollection();
    }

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

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getResetToken(): ?string
    {
        return $this->resetToken;
    }

    public function setResetToken(?string $resetToken): static
    {
        $this->resetToken = $resetToken;

        return $this;
    }

    public function getTokenResetPasswordExpireAt(): ?\DateTimeImmutable
    {
        return $this->tokenResetPasswordExpireAt;
    }

    public function setTokenResetPasswordExpireAt(?\DateTimeImmutable $tokenResetPasswordExpireAt): static
    {
        $this->tokenResetPasswordExpireAt = $tokenResetPasswordExpireAt;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(?bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }


    public function getPosition(): ?string
    {
        return $this->position;
    }

    public function setPosition(?string $position): void
    {
        $this->position = $position;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): void
    {
        $this->phoneNumber = $phoneNumber;
    }

    public function getInstitution(): ?string
    {
        return $this->institution;
    }

    public function setInstitution(?string $institution): void
    {
        $this->institution = $institution;
    }

    public function getLaboratory(): ?string
    {
        return $this->laboratory;
    }

    public function setLaboratory(?string $laboratory): void
    {
        $this->laboratory = $laboratory;
    }

    public function getOrcidNumber(): ?string
    {
        return $this->orcidNumber;
    }

    public function setOrcidNumber(?string $orcidNumber): void
    {
        $this->orcidNumber = $orcidNumber;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(?string $firstname): static
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(?string $lastname): static
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getTemporaryEmail(): ?string
    {
        return $this->temporaryEmail;
    }

    public function setTemporaryEmail(?string $temporaryEmail): static
    {
        $this->temporaryEmail = $temporaryEmail;

        return $this;
    }

    /**
     * @return Collection<int, UserProfile>
     */
    public function getUserProfiles(): Collection
    {
        return $this->userProfiles;
    }

    public function addUserProfile(UserProfile $userProfile): static
    {
        if (!$this->userProfiles->contains($userProfile)) {
            $this->userProfiles->add($userProfile);
            $userProfile->setUser($this);
        }

        return $this;
    }

    public function removeUserProfile(UserProfile $userProfile): static
    {
        if ($this->userProfiles->removeElement($userProfile)) {
            // set the owning side to null (unless already changed)
            if ($userProfile->getUser() === $this) {
                $userProfile->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, AffiliatedStructureUser>
     */
    public function getAffiliatedStructureUsers(): Collection
    {
        return $this->affiliatedStructureUsers;
    }

    public function addAffiliatedStructureUser(AffiliatedStructureUser $affiliatedStructureUser): static
    {
        if (!$this->affiliatedStructureUsers->contains($affiliatedStructureUser)) {
            $this->affiliatedStructureUsers->add($affiliatedStructureUser);
            $affiliatedStructureUser->setUser($this);
        }

        return $this;
    }

    public function removeAffiliatedStructureUser(AffiliatedStructureUser $affiliatedStructureUser): static
    {
        if ($this->affiliatedStructureUsers->removeElement($affiliatedStructureUser)) {
            // set the owning side to null (unless already changed)
            if ($affiliatedStructureUser->getUser() === $this) {
                $affiliatedStructureUser->setUser(null);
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
     * @return Collection<int, Publication>
     */
    public function getPublications(): Collection
    {
        return $this->publications;
    }

    public function addPublication(Publication $publication): static
    {
        if (!$this->publications->contains($publication)) {
            $this->publications->add($publication);
            $publication->setUser($this);
        }

        return $this;
    }

    public function removePublication(Publication $publication): static
    {
        if ($this->publications->removeElement($publication)) {
            // set the owning side to null (unless already changed)
            if ($publication->getUser() === $this) {
                $publication->setUser(null);
            }
        }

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
            $message->setSender($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getSender() === $this) {
                $message->setSender(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Contact>
     */
    public function getContacts(): Collection
    {
        return $this->contacts;
    }

    public function addContact(Contact $contact): static
    {
        if (!$this->contacts->contains($contact)) {
            $this->contacts->add($contact);
            $contact->setUser($this);
        }

        return $this;
    }

    public function removeContact(Contact $contact): static
    {
        if ($this->contacts->removeElement($contact)) {
            // set the owning side to null (unless already changed)
            if ($contact->getUser() === $this) {
                $contact->setUser(null);
            }
        }

        return $this;
    }
}

