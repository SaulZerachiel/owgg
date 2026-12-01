<?php

namespace App\Services;

use App\Models\Profile;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;

final class WeeklyPlayerSnapshotService
{
    public function __construct(private readonly PlayerStatsSnapshotService $stats) {}

    public function capture(Profile $player, ?CarbonInterface $at = null): bool
    {
        $weekStart = ($at ?? now())->startOfWeek()->toDateString();

        if ($player->snapshots()->whereDate('week_start', $weekStart)->exists()) {
            return false;
        }

        try {
            $snapshot = $player->snapshots()->firstOrCreate(
                ['week_start' => $weekStart],
                ['data' => $this->stats->payload($player)],
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($player->snapshots()->whereDate('week_start', $weekStart)->exists()) {
                return false;
            }

            throw $exception;
        }

        return $snapshot->wasRecentlyCreated;
    }
}
