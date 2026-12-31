<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class RateLimiter
{
    public function __construct(
        private readonly string $file,
        private readonly int $limit = 5,
        private readonly int $window = 300
    ) {
    }

    public function allowed(string $key): bool
    {
        $directory = dirname($this->file);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            return false;
        }
        $handle = fopen($this->file, 'c+');
        if ($handle === false) {
            return false;
        }
        @chmod($this->file, 0600);
        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }
            rewind($handle);
            $raw = stream_get_contents($handle);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($data)) {
                $data = [];
            }
            $now = time();
            $cutoff = $now - $this->window;
            $attempts = array_values(array_filter(
                (array)($data[$key] ?? []),
                static fn ($time): bool => is_int($time) && $time > $cutoff
            ));
            $allowed = count($attempts) < $this->limit;
            if ($allowed) {
                $attempts[] = $now;
            }
            $data[$key] = $attempts;

            // Prune old keys to keep the file bounded.
            foreach ($data as $storedKey => $storedAttempts) {
                if (!is_array($storedAttempts)) {
                    unset($data[$storedKey]);
                    continue;
                }
                $recent = array_values(array_filter($storedAttempts, static fn ($time): bool => is_int($time) && $time > $cutoff));
                if ($recent === []) {
                    unset($data[$storedKey]);
                } else {
                    $data[$storedKey] = $recent;
                }
            }

            $encoded = json_encode($data, JSON_THROW_ON_ERROR);
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, $encoded) === false) {
                return false;
            }
            fflush($handle);
            return $allowed;
        } catch (\Throwable) {
            return false;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
