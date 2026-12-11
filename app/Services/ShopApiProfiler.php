<?php

namespace App\Services;

class ShopApiProfiler
{
    /** @var array<int, array{method: string, path: string, status: int, elapsed_ms: float}> */
    private array $entries = [];

    private float $wallDurationMs = 0.0;

    public function reset(): void
    {
        $this->entries = [];
        $this->wallDurationMs = 0.0;
    }

    public function record(string $method, string $path, int $status, float $elapsedMs): void
    {
        $duration = round(max(0.0, $elapsedMs), 1);

        $this->entries[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'status' => $status,
            'elapsed_ms' => $duration,
        ];
        $this->wallDurationMs = round($this->wallDurationMs + $duration, 1);
    }

    /**
     * Ghi nhận một nhóm request chạy song song qua Http::pool; cộng 1 lần wall time vào Server-Timing.
     *
     * @param  array<int, array{method: string, path: string, status: int, elapsed_ms: float}>  $entries
     */
    public function recordBatch(array $entries, float $wallElapsedMs): void
    {
        if ($entries === []) {
            return;
        }

        foreach ($entries as $entry) {
            $this->entries[] = [
                'method' => strtoupper((string) ($entry['method'] ?? 'GET')),
                'path' => (string) ($entry['path'] ?? '/'),
                'status' => (int) ($entry['status'] ?? 0),
                'elapsed_ms' => round(max(0.0, (float) ($entry['elapsed_ms'] ?? 0)), 1),
            ];
        }

        $this->wallDurationMs = round($this->wallDurationMs + max(0.0, $wallElapsedMs), 1);
    }

    public function totalDurationMs(): float
    {
        return $this->wallDurationMs;
    }

    public function sumEntriesDurationMs(): float
    {
        $sum = 0.0;
        foreach ($this->entries as $entry) {
            $sum += $entry['elapsed_ms'];
        }

        return round($sum, 1);
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return array<int, array{method: string, path: string, status: int, elapsed_ms: float}>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    public function toServerTimingHeader(): string
    {
        $duration = number_format($this->totalDurationMs(), 1, '.', '');
        $count = $this->count();
        $label = $count === 1 ? '1 call' : $count.' calls';

        return sprintf('shop_api;dur=%s;desc="%s"', $duration, $label);
    }
}
