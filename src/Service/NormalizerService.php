<?php

namespace App\Service;

class NormalizerService
{
    public function normalizeJson(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $normalized[] = [
                'external_id' => $item['id'],
                'title' => $item['title'],
                'type' => $this->normalizeType($item['type'] ?? 'text'),
                'views' => $item['metrics']['views'] ?? 0,
                'likes' => $item['metrics']['likes'] ?? 0,
                'duration' => $item['metrics']['duration'] ?? null,
                'reading_time' => $item['metrics']['reading_time'] ?? null,
                'reactions' => $item['metrics']['reactions'] ?? 0,
                'comments' => $item['metrics']['comments'] ?? 0,
                'published_at' => $item['published_at'],
                'tags' => $item['tags'] ?? [],
                'provider' => 'json_provider',
            ];
        }

        return $normalized;
    }

    public function normalizeXml(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $categories = [];

            if (isset($item->categories->category)) {
                foreach ($item->categories->category as $category) {
                    $categories[] = (string) $category;
                }
            }

            $normalized[] = [
                'external_id' => (string) $item->id,
                'title' => (string) $item->headline,
                'type' => $this->normalizeType((string) $item->type),
                'views' => (int) $item->stats->views,
                'likes' => (int) $item->stats->likes,
                'duration' => (string) $item->stats->duration,
                'reading_time' => (int) ($item->stats->reading_time ?? 0),
                'reactions' => (int) ($item->stats->reactions ?? 0),
                'comments' => (int) ($item->stats->comments ?? 0),
                'published_at' => (string) $item->publication_date,
                'tags' => $categories,
                'provider' => 'xml_provider',
            ];
        }

        return $normalized;
    }

    private function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));

        return match ($type) {
            'video' => 'video',
            'article', 'text', 'metin' => 'text',
            default => 'text',
        };
    }
}
