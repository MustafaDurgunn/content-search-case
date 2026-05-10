<?php

namespace App\Tests;

use App\Service\NormalizerService;
use PHPUnit\Framework\TestCase;

class NormalizerServiceTest extends TestCase
{
    public function testNormalizeJsonContent(): void
    {
        $normalizer = new NormalizerService();

        $items = [[
            'id' => 'a1',
            'title' => 'Readable Architecture Notes',
            'type' => 'article',
            'metrics' => [
                'reading_time' => 8,
                'reactions' => 120,
                'comments' => 4,
            ],
            'published_at' => '2026-05-01T10:00:00Z',
            'tags' => ['architecture'],
        ]];

        $normalized = $normalizer->normalizeJson($items);

        $this->assertSame('a1', $normalized[0]['external_id']);
        $this->assertSame('Readable Architecture Notes', $normalized[0]['title']);
        $this->assertSame('text', $normalized[0]['type']);
        $this->assertSame(8, $normalized[0]['reading_time']);
        $this->assertSame(120, $normalized[0]['reactions']);
        $this->assertSame('json_provider', $normalized[0]['provider']);
    }

    public function testNormalizeXmlContent(): void
    {
        $normalizer = new NormalizerService();
        $xml = simplexml_load_string(<<<'XML'
<items>
  <item>
    <id>v1</id>
    <headline>Docker Basics</headline>
    <type>video</type>
    <stats>
      <views>22000</views>
      <likes>1800</likes>
      <duration>25:15</duration>
    </stats>
    <publication_date>2026-05-01</publication_date>
    <categories>
      <category>devops</category>
      <category>containers</category>
    </categories>
  </item>
</items>
XML);

        $normalized = $normalizer->normalizeXml([$xml->item]);

        $this->assertSame('v1', $normalized[0]['external_id']);
        $this->assertSame('Docker Basics', $normalized[0]['title']);
        $this->assertSame('video', $normalized[0]['type']);
        $this->assertSame(22000, $normalized[0]['views']);
        $this->assertSame(1800, $normalized[0]['likes']);
        $this->assertSame(['devops', 'containers'], $normalized[0]['tags']);
        $this->assertSame('xml_provider', $normalized[0]['provider']);
    }
}
