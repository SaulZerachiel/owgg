<?php

namespace App\Services;

use App\Models\PlayerSnapshot;
use App\Models\Profile;
use Illuminate\Support\Arr;

final class PlayerSnapshotComparer
{
    public function __construct(private readonly PlayerStatsSnapshotService $stats) {}

    /**
     * @return array{
     *     has_previous_snapshot: bool,
     *     snapshot_date: string|null,
     *     diff: array<string, array{before: int|float, now: int|float, change: int|float}>,
     *     unchanged_count: int
     * }
     */
    public function diff(Profile $player): array
    {
        $weekStart = now()->startOfWeek()->toDateString();
        $snapshot = $player->snapshots()
            ->whereDate('week_start', '<', $weekStart)
            ->orderByDesc('week_start')
            ->first();

        if (! $snapshot instanceof PlayerSnapshot) {
            return [
                'has_previous_snapshot' => false,
                'snapshot_date' => null,
                'diff' => [],
                'unchanged_count' => 0,
            ];
        }

        $before = Arr::dot($snapshot->data);
        $current = Arr::dot($this->stats->payload($player));
        $diff = [];
        $unchangedCount = 0;

        foreach ($current as $path => $now) {
            if ($path === 'schema_version' || str_ends_with($path, '.season')
                || ! array_key_exists($path, $before)
                || ! is_numeric($before[$path])
                || ! is_numeric($now)) {
                continue;
            }

            $beforeValue = $before[$path] + 0;
            $nowValue = $now + 0;

            if ($beforeValue === $nowValue) {
                $unchangedCount++;

                continue;
            }

            $diff[$path] = [
                'before' => $beforeValue,
                'now' => $nowValue,
                'change' => $nowValue - $beforeValue,
            ];
        }

        return [
            'has_previous_snapshot' => true,
            'snapshot_date' => $snapshot->week_start->toDateString(),
            'diff' => $diff,
            'unchanged_count' => $unchangedCount,
        ];
    }
}
