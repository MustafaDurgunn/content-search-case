<?php

namespace App\Provider;

interface ProviderInterface
{
    public function getName(): string;

    public function fetch(): array;

    public function normalize(array $items): array;
}
