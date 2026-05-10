<?php

namespace App\Tests;

use App\Entity\Content;
use App\Service\ContentCacheService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SearchControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();

        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->resetSchema();
        static::getContainer()->get(ContentCacheService::class)->clear();

        $this->persistContent([
            'title' => 'Go Programming Tutorial',
            'type' => 'video',
            'score' => 10.0,
            'provider' => 'json_provider',
            'externalId' => 'go-1',
            'views' => 10000,
            'likes' => 800,
            'publishedAt' => '2026-05-01',
            'tags' => ['go'],
        ]);

        $this->persistContent([
            'title' => 'Advanced Go Patterns',
            'type' => 'video',
            'score' => 100.0,
            'provider' => 'json_provider',
            'externalId' => 'go-2',
            'views' => 20000,
            'likes' => 1600,
            'publishedAt' => '2026-05-02',
            'tags' => ['go', 'advanced'],
        ]);

        $this->persistContent([
            'title' => 'Clean Architecture Notes',
            'type' => 'text',
            'score' => 90.0,
            'provider' => 'xml_provider',
            'externalId' => 'text-1',
            'views' => 0,
            'likes' => 0,
            'publishedAt' => '2026-05-03',
            'tags' => ['architecture'],
        ]);

        $this->entityManager->flush();
    }

    public function testSearchEndpointFiltersSortsByRelevanceAndPaginates(): void
    {
        $this->client->request('GET', '/api/search?q=Go&type=video&page=1&limit=1');

        $this->assertResponseIsSuccessful();

        $payload = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertSame(1, $payload['page']);
        $this->assertSame(1, $payload['limit']);
        $this->assertSame(2, $payload['total']);
        $this->assertSame(2, $payload['total_pages']);
        $this->assertTrue($payload['has_next']);
        $this->assertCount(1, $payload['results']);
        $this->assertSame('Go Programming Tutorial', $payload['results'][0]['title']);
        $this->assertSame(75, $payload['results'][0]['relevance_score']);
    }

    private function resetSchema(): void
    {
        $metadata = [$this->entityManager->getClassMetadata(Content::class)];
        $schemaTool = new SchemaTool($this->entityManager);

        $this->entityManager->getConnection()->executeStatement('DROP TABLE IF EXISTS content');
        $schemaTool->createSchema($metadata);
    }

    private function persistContent(array $data): void
    {
        $content = (new Content())
            ->setTitle($data['title'])
            ->setType($data['type'])
            ->setScore($data['score'])
            ->setProvider($data['provider'])
            ->setRawData($data)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setExternalId($data['externalId'])
            ->setViews($data['views'])
            ->setLikes($data['likes'])
            ->setPublishedAt(new \DateTimeImmutable($data['publishedAt']))
            ->setTags($data['tags']);

        $this->entityManager->persist($content);
    }
}
