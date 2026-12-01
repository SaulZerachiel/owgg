<?php

namespace App\Console\Commands;

use App\Models\Profile;
use App\Services\WeeklyPlayerSnapshotService;
use Illuminate\Console\Command;

class TakePlayerSnapshots extends Command
{
    protected $signature = 'snapshots:take {--player= : Snapshot one player by OverFast player ID}';

    protected $description = 'Capture the current OverFast stats for each player once per week';

    public function handle(WeeklyPlayerSnapshotService $snapshots): int
    {
        $query = Profile::query();
        $playerId = $this->option('player');

        if (is_string($playerId) && $playerId !== '') {
            $query->where('player_id', $playerId);

            if (! $query->exists()) {
                $this->error("Player [{$playerId}] was not found.");

                return self::FAILURE;
            }
        }

        $created = 0;
        $skipped = 0;

        $query->each(function (Profile $player) use ($snapshots, &$created, &$skipped): void {
            if ($snapshots->capture($player)) {
                $created++;
            } else {
                $skipped++;
            }
        });

        $this->info("Snapshots created: {$created}; skipped: {$skipped}.");

        return self::SUCCESS;
    }
}
