<?php

namespace App\Service;

class RetryService
{
    public function run(callable $callback, int $maxAttempts = 3, int $initialDelayMs = 200): mixed
    {
        $attempt = 0;
        $delayMs = $initialDelayMs;

        while (true) {
            try {
                return $callback();
            } catch (\Throwable $exception) {
                $attempt++;

                if ($attempt >= $maxAttempts) {
                    throw $exception;
                }

                usleep($delayMs * 1000);
                $delayMs *= 2;
            }
        }
    }
}