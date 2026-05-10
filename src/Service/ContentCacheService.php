<?php

namespace App\Service;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class ContentCacheService
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly CacheItemPoolInterface $cacheItemPool
    ) {
    }

    public function get(string $key, callable $callback, int $ttl = 300): mixed
    {
        return $this->cache->get($key, function (ItemInterface $item) use ($callback, $ttl) {
            $item->expiresAfter($ttl);

            return $callback();
        });
    }

    public function delete(string $key): void
    {
        $this->cache->delete($key);
    }

    public function clear(): bool
    {
        return $this->cacheItemPool->clear();
    }
}
