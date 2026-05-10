<?php

namespace App\Controller;

use App\Repository\ContentRepository;
use App\Service\ContentCacheService;
use App\Service\SearchRelevanceService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class SearchController extends AbstractController
{
    #[Route('/api/search', name: 'api_search', methods: ['GET'])]
    public function search(
        Request $request,
        ContentRepository $contentRepository,
        ContentCacheService $cacheService,
        SearchRelevanceService $relevanceService
    ): JsonResponse {
        $query = trim((string) $request->query->get('q', ''));
        $type = trim((string) $request->query->get('type', ''));

        $page = max(1, (int) $request->query->get('page', 1));
        $limit = (int) $request->query->get('limit', 5);

        if ($limit < 1 || $limit > 50) {
            return $this->json([
                'error' => true,
                'message' => 'Limit değeri 1 ile 50 arasında olmalıdır.'
            ], 400);
        }

        if ($type && !in_array($type, ['video', 'text'], true)) {
            return $this->json([
                'error' => true,
                'message' => 'Type değeri sadece video veya text olabilir.'
            ], 400);
        }

        $cacheKey = sprintf(
            'search_%s_%s_%d_%d',
            md5($query),
            $type ?: 'all',
            $page,
            $limit
        );

        $response = $cacheService->get($cacheKey, function () use (
            $contentRepository,
            $relevanceService,
            $query,
            $type,
            $page,
            $limit
        ) {
            $qb = $contentRepository->createQueryBuilder('c');

            if ($query !== '') {
                $normalizedQuery = mb_strtolower($query);

                $qb->addSelect(
                    'CASE
                        WHEN LOWER(c.title) = :exactQuery THEN 100
                        WHEN LOWER(c.title) LIKE :prefixQuery THEN 75
                        WHEN LOWER(c.title) LIKE :query THEN 50
                        WHEN LOWER(c.provider) LIKE :query THEN 10
                        ELSE 0
                    END AS HIDDEN relevanceScore'
                )
                    ->andWhere('LOWER(c.title) LIKE :query OR LOWER(c.provider) LIKE :query')
                    ->setParameter('exactQuery', $normalizedQuery)
                    ->setParameter('prefixQuery', $normalizedQuery . '%')
                    ->setParameter('query', '%' . $normalizedQuery . '%');
            }

            if ($type !== '') {
                $qb->andWhere('c.type = :type')
                   ->setParameter('type', $type);
            }

            if ($query !== '') {
                $qb->orderBy('relevanceScore', 'DESC')
                   ->addOrderBy('c.score', 'DESC');
            } else {
                $qb->orderBy('c.score', 'DESC');
            }

            $qb->setFirstResult(($page - 1) * $limit)
               ->setMaxResults($limit);

            $paginator = new Paginator($qb->getQuery());
            $total = count($paginator);
            $totalPages = (int) ceil($total / $limit);

            $data = [];

            foreach ($paginator as $content) {
                $data[] = [
                    'id' => $content->getId(),
                    'title' => $content->getTitle(),
                    'type' => $content->getType(),
                    'score' => $content->getScore(),
                    'provider' => $content->getProvider(),
                    'views' => $content->getViews(),
                    'likes' => $content->getLikes(),
                    'tags' => $content->getTags(),
                    'relevance_score' => $relevanceService->calculate($content, $query),
                ];
            }

            return [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_previous' => $page > 1,
                'results' => $data
            ];
        });

        return $this->json($response);
    }
}
