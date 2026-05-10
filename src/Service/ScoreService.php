<?php

namespace App\Service;

class ScoreService
{
    public function calculate(array $item): float
    {
        $type = $item['type'];

        $baseScore = $this->calculateBaseScore($item, $type);
        $typeCoefficient = $this->getTypeCoefficient($type);
        $freshnessScore = $this->calculateFreshnessScore($item['published_at']);
        $engagementScore = $this->calculateEngagementScore($item, $type);

        return round(($baseScore * $typeCoefficient) + $freshnessScore + $engagementScore, 2);
    }

    private function calculateBaseScore(array $item, string $type): float
    {
        if ($type === 'video') {
            return ($item['views'] / 1000) + ($item['likes'] / 100);
        }

        return ($item['reading_time'] ?? 0) + (($item['reactions'] ?? 0) / 50);
    }

    private function getTypeCoefficient(string $type): float
    {
        return $type === 'video' ? 1.5 : 1.0;
    }

    private function calculateFreshnessScore(string $publishedAt): int
    {
        $publishedDate = new \DateTimeImmutable($publishedAt);
        $now = new \DateTimeImmutable();
        $diffDays = (int) $publishedDate->diff($now)->format('%a');

        if ($diffDays <= 7) {
            return 5;
        }

        if ($diffDays <= 30) {
            return 3;
        }

        if ($diffDays <= 90) {
            return 1;
        }

        return 0;
    }

    private function calculateEngagementScore(array $item, string $type): float
    {
        if ($type === 'video') {
            if (($item['views'] ?? 0) === 0) {
                return 0;
            }

            return (($item['likes'] ?? 0) / $item['views']) * 10;
        }

        if (($item['reading_time'] ?? 0) === 0) {
            return 0;
        }

        return (($item['reactions'] ?? 0) / $item['reading_time']) * 5;
    }
}