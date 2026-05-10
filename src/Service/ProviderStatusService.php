<?php

namespace App\Service;

class ProviderStatusService
{
    private const STORAGE_FILE = '/provider_status.json';

    public function __construct(
        private readonly string $storagePath = __DIR__ . '/../../var/cache'
    ) {
    }

    public function markSuccess(string $provider, int $importedCount): void
    {
        $this->updateStatus($provider, [
            'status' => 'healthy',
            'last_import_at' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'last_imported_count' => $importedCount,
            'last_error' => null,
        ]);
    }

    public function markFailure(string $provider, string $message): void
    {
        $this->updateStatus($provider, [
            'status' => 'failed',
            'last_error' => $message,
        ]);
    }

    public function getStatuses(array $providerNames): array
    {
        $data = $this->readStatuses();
        $statuses = [];

        foreach ($providerNames as $providerName) {
            $providerStatus = $data[$providerName] ?? [];
            $status = $providerStatus['status'] ?? 'waiting';

            $statuses[] = [
                'name' => $providerName,
                'label' => $this->humanizeProviderName($providerName),
                'status' => $status,
                'status_label' => match ($status) {
                    'healthy' => 'Sağlıklı',
                    'failed' => 'Hatalı',
                    default => 'Bekliyor',
                },
                'last_import_at' => $providerStatus['last_import_at'] ?? null,
                'last_imported_count' => $providerStatus['last_imported_count'] ?? null,
                'last_error' => $providerStatus['last_error'] ?? null,
            ];
        }

        return $statuses;
    }

    private function updateStatus(string $provider, array $status): void
    {
        $file = $this->getStorageFile();
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            throw new \RuntimeException('Provider status storage could not be opened.');
        }

        try {
            flock($handle, LOCK_EX);

            $data = $this->decodeStream($handle);
            $data[$provider] = array_merge($data[$provider] ?? [], $status);

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($data, JSON_PRETTY_PRINT));
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function readStatuses(): array
    {
        $file = $this->getStorageFile();
        $handle = fopen($file, 'c+');

        if ($handle === false) {
            return [];
        }

        try {
            flock($handle, LOCK_SH);

            return $this->decodeStream($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function decodeStream($handle): array
    {
        rewind($handle);
        $content = stream_get_contents($handle);
        $data = json_decode($content ?: '{}', true);

        return is_array($data) ? $data : [];
    }

    private function getStorageFile(): string
    {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0775, true);
        }

        return rtrim($this->storagePath, '/\\') . self::STORAGE_FILE;
    }

    private function humanizeProviderName(string $providerName): string
    {
        $label = ucwords(str_replace('_', ' ', $providerName));

        return str_replace(['Json', 'Xml'], ['JSON', 'XML'], $label);
    }
}
