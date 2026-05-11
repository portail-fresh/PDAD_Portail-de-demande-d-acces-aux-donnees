<?php
namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
class DoiService
{
    private HttpClientInterface $client;
    private string $baseUrl;

    public function __construct(HttpClientInterface $client, string $baseUrl)
    {
        $this->client = $client;
        $this->baseUrl = $baseUrl;
    }

    public function fetchDoiReference(string $articleName): array
    {
        $response = $this->client->request(
            'GET',
            $this->baseUrl . '/' . urlencode($articleName)
        );

        if (200 !== $response->getStatusCode()) {
            throw new NotFoundHttpException('DOI non trouvé pour cet article.');
        }

        return $response->toArray();
    }
}
