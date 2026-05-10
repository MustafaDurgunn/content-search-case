<?php

namespace App\Tests;

use App\Service\ScoreService;
use PHPUnit\Framework\TestCase;

class ScoreServiceTest extends TestCase
{
    public function testCalculateVideoScore(): void
    {
        $scoreService = new ScoreService();

        $item = [
            'type' => 'video',
            'views' => 10000,
            'likes' => 1000,
            'published_at' => (new \DateTimeImmutable('-3 days'))->format('Y-m-d'),
        ];

        $score = $scoreService->calculate($item);

        $this->assertIsFloat($score);
        $this->assertSame(36.0, $score);
    }

    public function testCalculateArticleScore(): void
    {
        $scoreService = new ScoreService();

        $item = [
            'type' => 'article',
            'reading_time' => 8,
            'reactions' => 100,
            'published_at' => (new \DateTimeImmutable('-20 days'))->format('Y-m-d'),
        ];

        $score = $scoreService->calculate($item);

        $this->assertIsFloat($score);
        $this->assertSame(75.5, $score);
    }
}
