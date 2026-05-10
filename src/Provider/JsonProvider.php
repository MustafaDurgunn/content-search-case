<?php

namespace App\Provider;

use App\Exception\ProviderFetchException;
use App\Service\NormalizerService;

class JsonProvider implements ProviderInterface
{
    public function __construct(
        private readonly NormalizerService $normalizerService
    ) {
    }

    public function getName(): string
    {
        return 'json_provider';
    }

    public function fetch(): array
    {
        $filePath = dirname(__DIR__, 2) . '/data/provider_json.json';

        if (!file_exists($filePath)) {
            throw new ProviderFetchException('JSON provider file not found.');
        }

        $json = file_get_contents($filePath);

        if ($json === false) {
            throw new ProviderFetchException('JSON provider file could not be read.');
        }

        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ProviderFetchException('Invalid JSON provider data.');
        }

        return $data['contents'] ?? [];
    }

    public function normalize(array $items): array
    {
        return $this->normalizerService->normalizeJson($items);
    }
}
