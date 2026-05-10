<?php

namespace App\Service;

use App\Entity\Content;

class SearchRelevanceService
{
    public function calculate(Content $content, string $query): int
    {
        $query = mb_strtolower(trim($query));

        if ($query === '') {
            return 0;
        }

        $title = mb_strtolower((string) $content->getTitle());
        $provider = mb_strtolower((string) $content->getProvider());

        if ($title === $query) {
            return 100;
        }

        if (str_starts_with($title, $query)) {
            return 75;
        }

        if (str_contains($title, $query)) {
            return 50;
        }

        if (str_contains($provider, $query)) {
            return 10;
        }

        return 0;
    }
}
