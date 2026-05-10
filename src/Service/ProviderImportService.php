<?php

namespace App\Service;

use App\Entity\Content;
use App\Provider\ProviderInterface;
use App\Repository\ContentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class ProviderImportService
{
    public function __construct(
        #[AutowireIterator('app.content_provider')]
        private readonly iterable $providers,
        private readonly ScoreService $scoreService,
        private readonly EntityManagerInterface $entityManager,
        private readonly ContentRepository $contentRepository,
        private readonly ProviderRateLimiterService $rateLimiterService,
        private readonly RetryService $retryService,
        private readonly ContentCacheService $cacheService,
        private readonly ProviderStatusService $providerStatusService,
        private readonly LoggerInterface $logger
    ) {
    }

    public function import(): void
    {
        try {
            $this->logger->info('Content import started.');
            $importedCount = 0;
            $providerImportedCounts = [];

            foreach ($this->providers as $provider) {
                if (!$provider instanceof ProviderInterface) {
                    continue;
                }

                $providerName = $provider->getName();
                $providerImportedCount = 0;

                try {
                    $this->rateLimiterService->wait($providerName);

                    $items = $this->retryService->run(function () use ($provider) {
                        return $provider->fetch();
                    });

                    $normalizedItems = $provider->normalize($items);

                    foreach ($normalizedItems as $item) {
                        $content = $this->contentRepository->findOneBy([
                            'externalId' => $item['external_id'],
                            'provider' => $item['provider'],
                        ]);

                        if (!$content) {
                            $content = new Content();
                            $content->setCreatedAt(new \DateTimeImmutable());
                        }

                        $content->setTitle($item['title']);
                        $content->setType($item['type']);
                        $content->setProvider($item['provider']);
                        $content->setExternalId($item['external_id']);
                        $content->setViews($item['views']);
                        $content->setLikes($item['likes']);
                        $content->setTags($item['tags']);
                        $content->setRawData($item);
                        $content->setScore($this->scoreService->calculate($item));
                        $content->setPublishedAt(new \DateTimeImmutable($item['published_at']));

                        $this->entityManager->persist($content);
                        $providerImportedCount++;
                        $importedCount++;
                    }

                    $providerImportedCounts[$providerName] = $providerImportedCount;
                } catch (\Throwable $exception) {
                    $this->providerStatusService->markFailure($providerName, $exception->getMessage());

                    throw $exception;
                }
            }

            try {
                $this->entityManager->flush();
            } catch (\Throwable $exception) {
                foreach (array_keys($providerImportedCounts) as $providerName) {
                    $this->providerStatusService->markFailure($providerName, $exception->getMessage());
                }

                throw $exception;
            }

            foreach ($providerImportedCounts as $providerName => $providerImportedCount) {
                $this->providerStatusService->markSuccess($providerName, $providerImportedCount);
            }

            $this->cacheService->clear();

            $this->logger->info('Content import completed successfully.', [
                'count' => $importedCount,
            ]);
        } catch (\Throwable $exception) {
            $this->logger->error('Content import failed.', [
                'message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            throw $exception;
        }
    }
}
