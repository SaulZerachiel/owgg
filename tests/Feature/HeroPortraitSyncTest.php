<?php

use App\Models\AllHeroesStats;
use App\Models\Hero;
use App\Models\HeroStats;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('hero portrait sync fetches the catalog once and stores portraits by hero key', function () {
    Http::fake([
        '*/heroes*' => Http::response([
            [
                'key' => 'ana',
                'name' => 'Ana',
                'role' => 'support',
                'portrait' => 'https://example.test/ana.png',
            ],
            [
                'key' => 'winston',
                'name' => 'Winston',
                'role' => 'tank',
                'portrait' => 'https://example.test/winston.png',
            ],
        ]),
    ]);

    expect(Artisan::call('heroes:sync-portraits'))->toBe(0)
        ->and(Hero::query()->whereKey('ana')->value('portrait'))->toBe('https://example.test/ana.png')
        ->and(Hero::query()->whereKey('winston')->value('portrait'))->toBe('https://example.test/winston.png');

    Http::assertSentCount(1);
});

test('stats returns stored hero portraits without calling OverFast', function () {
    $user = User::factory()->create([
        'battletag' => 'Player-1234',
        'stats_synced_at' => now(),
    ]);
    $profile = Profile::factory()->for($user)->create();
    AllHeroesStats::factory()->create(['player_id' => $profile->player_id]);
    $role = Role::factory()->create();
    $hero = Hero::factory()->create([
        'hero_id' => 'ana',
        'hero_name' => 'Ana',
        'role_id' => $role->role_id,
        'portrait' => 'https://example.test/ana.png',
    ]);
    $secondHero = Hero::factory()->create([
        'hero_id' => 'winston',
        'hero_name' => 'Winston',
        'role_id' => $role->role_id,
        'portrait' => 'https://example.test/winston.png',
    ]);
    HeroStats::factory()->create([
        'player_id' => $profile->player_id,
        'hero_id' => $hero->hero_id,
        'games_played' => 20,
    ]);
    HeroStats::factory()->create([
        'player_id' => $profile->player_id,
        'hero_id' => $secondHero->hero_id,
        'games_played' => 10,
    ]);

    Http::fake();

    $this->actingAs($user)
        ->get(route('statistics.show', ['playerId' => $user->battletag]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroStats.0.portrait', 'https://example.test/ana.png')
            ->where('heroStats.0.heroId', $hero->hero_id)
            ->where('heroStats.1.portrait', 'https://example.test/winston.png')
            ->where('heroStats.1.heroId', $secondHero->hero_id),
        );

    Http::assertNothingSent();
});

test('a missing hero portrait is lazily synced and reused from the database', function () {
    $user = User::factory()->create(['battletag' => 'Player-1234']);
    $role = Role::factory()->create(['role_id' => 'support']);
    $hero = Hero::factory()->create([
        'hero_id' => 'ana',
        'hero_name' => 'Ana',
        'role_id' => $role->role_id,
        'portrait' => null,
    ]);

    Http::fake([
        '*/heroes*' => Http::response([
            [
                'key' => 'ana',
                'name' => 'Ana',
                'role' => 'support',
                'portrait' => 'https://example.test/ana.png',
            ],
        ]),
    ]);

    $url = route('statistics.hero-portrait', [
        'playerId' => $user->battletag,
        'heroId' => $hero->hero_id,
    ]);

    $this->actingAs($user)
        ->getJson($url)
        ->assertOk()
        ->assertJson(['portrait' => 'https://example.test/ana.png']);

    $this->getJson($url)
        ->assertOk()
        ->assertJson(['portrait' => 'https://example.test/ana.png']);

    expect($hero->fresh()->portrait)->toBe('https://example.test/ana.png');
    Http::assertSentCount(1);
});

test('a failed OverFast portrait lookup returns no portrait without failing the request', function () {
    $user = User::factory()->create(['battletag' => 'Player-1234']);
    $role = Role::factory()->create(['role_id' => 'support']);
    $hero = Hero::factory()->create([
        'hero_id' => 'ana',
        'role_id' => $role->role_id,
        'portrait' => null,
    ]);

    Http::fake([
        '*/heroes*' => Http::response([], 503),
    ]);

    $this->actingAs($user)
        ->getJson(route('statistics.hero-portrait', [
            'playerId' => $user->battletag,
            'heroId' => $hero->hero_id,
        ]))
        ->assertOk()
        ->assertJson(['portrait' => null]);
});
