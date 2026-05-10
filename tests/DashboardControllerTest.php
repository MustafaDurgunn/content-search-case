<?php

namespace App\Tests;

use App\Entity\Content;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DashboardControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();

        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->resetSchema();
        $this->persistContent('First Video', 'video', 30.0, 'json_provider', 'v1');
        $this->persistContent('Second Video', 'video', 20.0, 'xml_provider', 'v2');
        $this->persistContent('Text Guide', 'text', 10.0, 'xml_provider', 't1');

        $this->entityManager->flush();
    }

    public function testDashboardRendersPaginatedContentList(): void
    {
        $this->client->request('GET', '/dashboard?sort=score&direction=DESC');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h2', 'İçerik Listesi');
        $this->assertSelectorTextContains('.panel-header .muted', '3 sonuç');
        $this->assertSelectorTextContains('select[name="limit"] option[selected]', '5 satır');
        $this->assertSelectorTextContains('thead', 'Görüntülenme');
        $this->assertSelectorTextContains('thead', 'Beğeni');
        $this->assertSelectorTextContains('tbody tr:first-child td:first-child', 'First Video');
        $this->assertSelectorTextContains('.side-panels h3', 'Provider Durumu');
    }

    private function resetSchema(): void
    {
        $metadata = [$this->entityManager->getClassMetadata(Content::class)];
        $schemaTool = new SchemaTool($this->entityManager);

        $this->entityManager->getConnection()->executeStatement('DROP TABLE IF EXISTS content');
        $schemaTool->createSchema($metadata);
    }

    private function persistContent(
        string $title,
        string $type,
        float $score,
        string $provider,
        string $externalId
    ): void {
        $content = (new Content())
            ->setTitle($title)
            ->setType($type)
            ->setScore($score)
            ->setProvider($provider)
            ->setRawData([])
            ->setCreatedAt(new \DateTimeImmutable())
            ->setExternalId($externalId)
            ->setViews($type === 'video' ? 1000 : 0)
            ->setLikes($type === 'video' ? 100 : 0)
            ->setPublishedAt(new \DateTimeImmutable('2026-05-01'))
            ->setTags([]);

        $this->entityManager->persist($content);
    }
}
