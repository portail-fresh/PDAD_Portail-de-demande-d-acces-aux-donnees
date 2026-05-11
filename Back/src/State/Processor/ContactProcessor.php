<?php

namespace App\State\Processor;


use App\Entity\Contact;
use ApiPlatform\Metadata\Operation;
use App\Service\TurnstileValidator;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use App\Service\ValidatorService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;


final class ContactProcessor implements ProcessorInterface
{

    public function __construct(
        private readonly RequestStack            $requestStack,
        private readonly Security                $security,
        private readonly TurnstileValidator      $turnstileValidator,
        private readonly EntityManagerInterface  $entityManager,
        private readonly ParameterBagInterface   $parameters,
        private readonly NotificationService     $notificationService,
        private readonly ValidatorService        $validatorService,
        private readonly TranslatorInterface     $translator
    ) {}


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        // Récupérer la requête courante
        $request = $this->requestStack->getCurrentRequest();

        // Décoder les données JSON envoyées dans le corps de la requête
        $requestData = json_decode($request->getContent(), true);

        // Traitement pour chaque opération
        switch ($operation->getName()) {

            case 'add-contact':
                return $this->handleAddContactRequest($requestData);


            default:
                // Gérer le cas où le nom de l'opération n'est pas reconnu
                return new JsonResponse(
                    [
                        "message" => $this->translator->trans('global.missing_provider_method'),
                        Response::HTTP_NOT_FOUND
                    ]
                );
        }
    }

    /**
     * Traite l'enregistrement de nouveau contact
     */
    public function handleAddContactRequest(array $requestData): JsonResponse
    {
        try {


            // Récupère l'utilisateur connecté
            $currentUser = $this->security->getUser();

            // Vérification des champs requis
            $requiredFields = ['email', 'subject', 'content', 'firstName', 'lastName'];
            $missingFields = array_filter($requiredFields, fn($key) => empty($requestData[$key]));

            if (!empty($missingFields)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.required_data_missing') . implode(', ', $missingFields)
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupération des données
            $email = $requestData['email'];
            // Validation du format de l'email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => $this->translator->trans('global.invalid_email_format')
                ], Response::HTTP_BAD_REQUEST);
            }
            $captchaToken = $requestData['captchaToken'];

            // On valide le token du captcha soumis par le client via le service Turnstile
            $data = $this->turnstileValidator->validate($captchaToken);
            if (!($data['success'] ?? false)) {
                return new JsonResponse([
                    'message' => $this->translator->trans('global.captcha_validation_failed'),
                    'debug'   => $data['error-codes'] ?? 'no codes',
                ], Response::HTTP_BAD_REQUEST);
            }
   
            $subject = $requestData['subject'];
            $content = $requestData['content'];
            $firstName = $requestData['firstName'];
            $lastName = $requestData['lastName'];
            // Vérification de la non contenance des caractères spéciaux pour nom et prénom à l'exception du (-)
            $this->validatorService->validateField($firstName, $this->translator->trans('fields.firstName'), [
                'no_special_chars' => true,
                'minLength' => 2,
                'maxLength' => 50,
            ]);
            $this->validatorService->validateField($lastName, $this->translator->trans('fields.lastName'), [
                'no_special_chars' => true,
                'minLength' => 2,
                'maxLength' => 50,
            ]);
            // Enregistrement contenu du contact
            $contact = new Contact();
            $contact->setEmail($email);
            $contact->setSubject($subject);
            $contact->setContent($content);
            $contact->setFirstName($firstName);
            $contact->setLastName($lastName);
            if($currentUser) {
                /** @var \App\Entity\User $currentUser */
                $contact->setUser($currentUser);
            }
            $this->entityManager->persist($contact);
            $this->entityManager->flush();

            // Envoie email à l'assistance de l application
           
            $dataMessage = [
                '$firstname' => $firstName,
                '$lastname' => $lastName,
                '$email' => $email,
                '$subject' => $subject,
                '$content' => $content
            ];
            $dataMessage['$subject'] = $subject;
            $this->notificationService->sendNotificationEmail(
                $this->parameters->get('app.email_assistance'),
                27,
                $dataMessage,
                null,
                null
            );

            return new JsonResponse([
                'message' => $this->translator->trans('global.contact_success'),
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

}
