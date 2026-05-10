<?php

namespace App\Service;

class ProviderRateLimiterService
{
    private const STORAGE_FILE = '/provider_rate_limits.json';

    public function __construct(
        private readonly int $maxRequestsPerMinute = 30,
        private readonly string $storagePath = __DIR__ . '/../../var/cache'
    ) {
    }

    public function wait(string $provider): void
    {
        while (true) {
            $handle = $this->openStorageFile();

            try {
                flock($handle, LOCK_EX);

                $now = time();
                $limits = $this->readLimits($handle);
                $requests = $limits[$provider] ?? [];

                $requests = array_values(array_filter(
                    $requests,
                    static fn (int $timestamp): bool => $timestamp > ($now - 60)
                ));

                if (count($requests) < $this->maxRequestsPerMinute) {
                    $requests[] = $now;
                    $limits[$provider] = $requests;
                    $this->writeLimits($handle, $limits);

                    return;
                }

                $oldestRequest = min($requests);
                $sleepSeconds = max(1, 60 - ($now - $oldestRequest));
            } finally {
                flock($handle, LOCK_UN);
                fclose($handle);
            }

            sleep($sleepSeconds);
        }
    }

    private function readLimits($handle): array
    {
        rewind($handle);
        $content = stream_get_contents($handle);
        $data = json_decode($content ?: '{}', true);

        return is_array($data) ? $data : [];
    }

    private function writeLimits($handle, array $limits): void
    {
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($limits, JSON_PRETTY_PRINT));
        fflush($handle);
    }

    private function openStorageFile()
    {
        $file = $this->getStorageFile();
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            throw new \RuntimeException('Provider rate limit storage could not be opened.');
        }

        return $handle;
    }

    private function getStorageFile(): string
    {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0775, true);
        }

        return rtrim($this->storagePath, '/\\') . self::STORAGE_FILE;
    }
}
