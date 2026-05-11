<?php

namespace App\Service;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class PaginationService
{
    public function paginateQuery(QueryBuilder $qb, int $page, int $itemsPerPage): array
    {
        $results = $qb->getQuery()->getArrayResult(); // Récupérer les résultats sous forme de tableau associatif avant la pagination
        $totalItems = count($results); // Compter le nombre total d'éléments
        $qb->setFirstResult(($page - 1) * $itemsPerPage) // Définir le premier résultat à récupérer
            ->setMaxResults($itemsPerPage); // Limiter le nombre de résultats à récupérer
        $results = $qb->getQuery()->getArrayResult(); // Récupérer les résultats paginés sous forme de tableau associatif après la pagination
        $pagination = [ // Ajouter les informations de pagination à la réponse
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'itemsPerPage' => $itemsPerPage,
            'totalPages' => ceil($totalItems / $itemsPerPage),
        ];
        $response['pagination'] = $pagination; // Ajouter les informations de pagination à la réponse
        $response['data'] = $results; // Ajouter les résultats à la réponse
        return $response;
    }
    public function paginateArray(array $array, int $page, int $itemsPerPage): array
    {
        $totalItems = count($array); // Compter le nombre total d'éléments
        $offset = ($page - 1) * $itemsPerPage; //
        $paginatedArray = array_slice($array, $offset, $itemsPerPage);
        $pagination = [ // Ajouter les informations de pagination à la réponse
            'totalItems' => $totalItems,
            'currentPage' => $page,
            'itemsPerPage' => $itemsPerPage,
            'totalPages' => ceil($totalItems / $itemsPerPage),
        ];
        $response['pagination'] = $pagination; // Ajouter les informations de pagination à la réponse
        $response['data'] = $paginatedArray; // Ajouter les résultats à la réponse
        return $response;
    }

    /**
     * Paginer les résultats d'une requête QueryBuilder avec Doctrine Paginator (pagination optionnelle)
     *
     * @param QueryBuilder $qb
     * @param int|null $page Numéro de page (optionnel)
     * @param int|null $itemsPerPage Nombre d’éléments par page (optionnel)
     * @return array Tableau contenant les résultats paginés et éventuellement les infos de pagination
     */
    public function paginateQueryWithPaginator(QueryBuilder $qb, ?int $page = null, ?int $itemsPerPage = null): array
    {
        // Si page et itemsPerPage sont renseignés et valides, on effectue la pagination
        if ($page !== null && $itemsPerPage !== null && $page > 0 && $itemsPerPage > 0) {

            // Calcul de l'offset (premier résultat à récupérer)
            $firstResult = ($page - 1) * $itemsPerPage;

            // Appliquer la pagination à la requête
            $qb->setFirstResult($firstResult)
                ->setMaxResults($itemsPerPage);

            // Utilisation de Doctrine Paginator pour optimiser la pagination
            $paginator = new Paginator($qb);
            $paginator->setUseOutputWalkers(false);

            // Nombre total d'éléments (avant pagination)
            $totalItems = count($paginator);
            // Récupérer les résultats paginés sous forme de tableau
            $results = iterator_to_array($paginator->getIterator());

            // Construire les informations de pagination à retourner
            return [
                'pagination' => [
                    'totalItems'   => $totalItems,
                    'currentPage'  => $page,
                    'itemsPerPage' => $itemsPerPage,
                    'totalPages'   => (int) ceil($totalItems / $itemsPerPage),
                ],
                'data' => $results,
            ];
        }

        // Sinon, pas de pagination, on récupère tous les résultats directement
        return [
            'data' => $qb->getQuery()->getResult(),
        ];
    }
}
