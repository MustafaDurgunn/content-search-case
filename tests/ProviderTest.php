<?php

namespace App\Tests;

use App\Provider\JsonProvider;
use App\Provider\XmlProvider;
use App\Service\NormalizerService;
use PHPUnit\Framework\TestCase;

class ProviderTest extends TestCase
{
    public function testJsonProviderFetchesAndNormalizesFixtureData(): void
    {
        $provider = new JsonProvider(new NormalizerService());

        $items = $provider->fetch();
        $normalized = $provider->normalize($items);

        $this->assertCount(5, $items);
        $this->assertSame('json_provider', $provider->getName());
        $this->assertSame('json_provider', $normalized[0]['provider']);
        $this->assertSame('Go Programming Tutorial', $normalized[0]['title']);
    }

    public function testXmlProviderFetchesAndNormalizesFixtureData(): void
    {
        $provider = new XmlProvider(new NormalizerService());

        $items = $provider->fetch();
        $normalized = $provider->normalize($items);

        $this->assertCount(4, $items);
        $this->assertSame('xml_provider', $provider->getName());
        $this->assertSame('xml_provider', $normalized[0]['provider']);
        $this->assertSame('Introduction to Docker', $normalized[0]['title']);
    }
}
