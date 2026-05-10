<?php

namespace App\Tests;

use App\Entity\Content;
use App\Service\SearchRelevanceService;
use PHPUnit\Framework\TestCase;

class SearchRelevanceServiceTest extends TestCase
{
    public function testCalculateRelevanceScoreByMatchStrength(): void
    {
        $service = new SearchRelevanceService();
        $content = (new Content())
            ->setTitle('Go Programming Tutorial')
            ->setProvider('json_provider');

        $this->assertSame(100, $service->calculate($content, 'Go Programming Tutorial'));
        $this->assertSame(75, $service->calculate($content, 'Go'));
        $this->assertSame(50, $service->calculate($content, 'Programming'));
        $this->assertSame(10, $service->calculate($content, 'json'));
        $this->assertSame(0, $service->calculate($content, 'missing'));
    }
}
