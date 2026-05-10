<?php

namespace App\Controller;

use App\Provider\ProviderInterface;
use App\Repository\ContentRepository;
use App\Service\ProviderStatusService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    public function __construct(
        #[AutowireIterator('app.content_provider')]
        private readonly iterable $providers,
        private readonly ProviderStatusService $providerStatusService
    ) {
    }

    #[Route('/dashboard', name: 'dashboard')]
    public function index(Request $request, ContentRepository $contentRepository): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $type = trim((string) $request->query->get('type', ''));
        $provider = trim((string) $request->query->get('provider', ''));
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = (int) $request->query->get('limit', 5);
        $limit = in_array($limit, [5, 10, 25, 50], true) ? $limit : 5;

        $sortMap = [
            'title' => 'title',
            'type' => 'type',
            'provider' => 'provider',
            'score' => 'score',
            'views' => 'views',
            'likes' => 'likes',
        ];

        $sort = (string) $request->query->get('sort', 'score');
        $sort = array_key_exists($sort, $sortMap) ? $sort : 'score';
        $direction = strtoupper((string) $request->query->get('direction', 'DESC'));
        $direction = $direction === 'ASC' ? 'ASC' : 'DESC';

        $qb = $contentRepository->createQueryBuilder('c');

        if ($query !== '') {
            $normalizedQuery = mb_strtolower($query);
            $qb->andWhere('LOWER(c.title) LIKE :query OR LOWER(c.provider) LIKE :query')
                ->setParameter('query', '%' . $normalizedQuery . '%');
        }

        if (in_array($type, ['video', 'text'], true)) {
            $qb->andWhere('c.type = :type')
                ->setParameter('type', $type);
        }

        if ($provider !== '') {
            $qb->andWhere('c.provider = :provider')
                ->setParameter('provider', $provider);
        }

        $qb->orderBy('c.' . $sortMap[$sort], $direction);

        if ($sort !== 'score') {
            $qb->addOrderBy('c.score', 'DESC');
        }

        $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);
        $totalPages = max(1, (int) ceil($total / $limit));

        if ($page > $totalPages) {
            return $this->redirectToRoute('dashboard', array_merge($request->query->all(), [
                'page' => $totalPages,
            ]));
        }

        $providerNames = $this->getProviderNames();

        return $this->render('dashboard/index.html.twig', [
            'contents' => iterator_to_array($paginator),
            'filters' => [
                'q' => $query,
                'type' => in_array($type, ['video', 'text'], true) ? $type : '',
                'provider' => $provider,
                'limit' => $limit,
            ],
            'sort' => [
                'field' => $sort,
                'direction' => $direction,
            ],
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages,
                'previous_page' => max(1, $page - 1),
                'next_page' => min($totalPages, $page + 1),
                'first_item' => $total > 0 ? (($page - 1) * $limit) + 1 : 0,
                'last_item' => min($page * $limit, $total),
                'items' => $this->getPaginationItems($page, $totalPages),
            ],
            'metrics' => $this->getMetrics($contentRepository, $providerNames),
            'provider_statuses' => $this->providerStatusService->getStatuses($providerNames),
        ]);
    }

    private function getProviderNames(): array
    {
        $providerNames = [];

        foreach ($this->providers as $provider) {
            if ($provider instanceof ProviderInterface) {
                $providerNames[] = $provider->getName();
            }
        }

        return $providerNames;
    }

    private function getPaginationItems(int $page, int $totalPages): array
    {
        if ($totalPages <= 7) {
            return range(1, $totalPages);
        }

        $items = [1];
        $start = max(2, $page - 1);
        $end = min($totalPages - 1, $page + 1);

        if ($start > 2) {
            $items[] = 'ellipsis-left';
        }

        for ($i = $start; $i <= $end; $i++) {
            $items[] = $i;
        }

        if ($end < $totalPages - 1) {
            $items[] = 'ellipsis-right';
        }

        $items[] = $totalPages;

        return $items;
    }

    private function getMetrics(ContentRepository $contentRepository, array $providerNames): array
    {
        $total = (int) $contentRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $video = (int) $contentRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.type = :type')
            ->setParameter('type', 'video')
            ->getQuery()
            ->getSingleScalarResult();

        $text = (int) $contentRepository->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.type = :type')
            ->setParameter('type', 'text')
            ->getQuery()
            ->getSingleScalarResult();

        $maxScore = (float) ($contentRepository->createQueryBuilder('c')
            ->select('MAX(c.score)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0);

        $providerCounts = [];
        foreach ($providerNames as $providerName) {
            $providerCounts[$providerName] = (int) $contentRepository->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.provider = :provider')
                ->setParameter('provider', $providerName)
                ->getQuery()
                ->getSingleScalarResult();
        }

        return [
            'total' => $total,
            'video' => $video,
            'text' => $text,
            'max_score' => $maxScore,
            'provider_counts' => $providerCounts,
        ];
    }
}
