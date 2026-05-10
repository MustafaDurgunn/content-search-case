<?php

namespace App\Provider;

use App\Exception\ProviderFetchException;
use App\Service\NormalizerService;

class XmlProvider implements ProviderInterface
{
    public function __construct(
        private readonly NormalizerService $normalizerService
    ) {
    }

    public function getName(): string
    {
        return 'xml_provider';
    }

    public function fetch(): array
    {
        $filePath = dirname(__DIR__, 2) . '/data/provider_xml.xml';

        if (!file_exists($filePath)) {
            throw new ProviderFetchException('XML provider file not found.');
        }

        $xmlContent = file_get_contents($filePath);

        if ($xmlContent === false) {
            throw new ProviderFetchException('XML provider file could not be read.');
        }

        $xml = simplexml_load_string($xmlContent);

        if ($xml === false) {
            throw new ProviderFetchException('Invalid XML provider data.');
        }

        if (!isset($xml->items->item)) {
            throw new ProviderFetchException('XML provider items not found.');
        }

        $items = [];

        foreach ($xml->items->item as $item) {
            $items[] = $item;
        }

        return $items;
    }

    public function normalize(array $items): array
    {
        return $this->normalizerService->normalizeXml($items);
    }
}
