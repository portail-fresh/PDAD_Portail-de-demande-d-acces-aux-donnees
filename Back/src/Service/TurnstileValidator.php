<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Cette classe permet de valider un token Turnstile (captcha) côté serveur.
 * Elle utilise un HttpClient pour envoyer la requête de validation à l'API Turnstile.
 */
class TurnstileValidator
{
    private string $verifyUrl;
    private string $secretKey;
    private HttpClientInterface $httpClient;

    public function __construct(
        HttpClientInterface $httpClient,
        string $verifyUrl,
        string $secretKey
    ) {
        $this->httpClient = $httpClient;
        $this->verifyUrl = $verifyUrl;
        $this->secretKey = $secretKey;
    }

    public function validate(string $token): array
    {
        // On envoie une requête POST à l'API Turnstile avec :
        // - la clé secrète du site
        // - le token reçu du front
        $response = $this->httpClient->request('POST', $this->verifyUrl, [
            'body' => [
                'secret' => $this->secretKey,
                'response' => $token,
            ],
        ]);
        // On récupère la réponse de l'API sous forme de tableau
        // 'toArray(false)' permet de convertir le JSON en tableau sans lancer d'exception
        return $response->toArray(false);
    }
}
