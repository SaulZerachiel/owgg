<?php

use App\Models\AllHeroesStats;
use App\Models\PlayerSnapshot;
use App\Models\Profile;
use App\Services\PlayerSnapshotComparer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

test('weekly snapshots are created once per player and compared with current stats', function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

    $player = Profile::factory()->create();
    AllHeroesStats::factory()->create([
        'player_id' => $player->player_id,
        'games_played' => 10,
    ]);

    expect(Artisan::call('snapshots:take', ['--player' => $player->player_id]))->toBe(0)
        ->and(PlayerSnapshot::query()->count())->toBe(1)
        ->and(PlayerSnapshot::query()->sole()->week_start->toDateString())->toBe('2026-11-30')
        ->and(Artisan::output())->toContain('Snapshots created: 1; skipped: 0.');

    expect(Artisan::call('snapshots:take', ['--player' => $player->player_id]))->toBe(0)
        ->and(PlayerSnapshot::query()->count())->toBe(1)
        ->and(Artisan::output())->toContain('Snapshots created: 0; skipped: 1.');

    $stats = AllHeroesStats::query()->whereKey($player->player_id)->firstOrFail();
    $stats->update(['games_played' => 13]);
    $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));

    $diff = app(PlayerSnapshotComparer::class)->diff($player->fresh());

    expect($diff['has_previous_snapshot'])->toBeTrue()
        ->and($diff['snapshot_date'])->toBe('2026-11-30')
        ->and($diff['diff']['all_heroes.games_played'])->toBe([
            'before' => 10,
            'now' => 13,
            'change' => 3,
        ])
        ->and($diff['unchanged_count'])->toBeGreaterThan(0);
});

test('comparison clearly reports when no previous weekly snapshot exists', function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));

    $player = Profile::factory()->create();

    expect(app(PlayerSnapshotComparer::class)->diff($player))->toBe([
        'has_previous_snapshot' => false,
        'snapshot_date' => null,
        'diff' => [],
        'unchanged_count' => 0,
    ]);
});
