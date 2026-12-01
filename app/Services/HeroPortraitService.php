<?php

namespace App\Services;

use App\Models\Hero;
use App\Models\Role;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use UnexpectedValueException;

final class HeroPortraitService
{
    public function __construct(private readonly OverfastService $overfast) {}

    public function portrait(Hero $hero): ?string
    {
        if (is_string($hero->portrait) && $hero->portrait !== '') {
            return $hero->portrait;
        }

        try {
            $this->sync();
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);

            return null;
        }

        return $hero->fresh()?->portrait;
    }

    public function sync(): int
    {
        $synced = 0;

        foreach ($this->overfast->heroes() as $hero) {
            $heroId = $hero['key'] ?? null;
            $heroName = $hero['name'] ?? null;
            $roleId = $hero['role'] ?? null;
            $portrait = $hero['portrait'] ?? null;

            if (! is_string($heroId) || $heroId === '' || ! is_string($heroName) || $heroName === '') {
                continue;
            }

            $existingHero = Hero::query()->find($heroId);

            if (! is_string($roleId) || $roleId === '') {
                $roleId = $existingHero?->role_id;
            }

            if (! is_string($roleId) || $roleId === '') {
                continue;
            }

            Role::query()->firstOrCreate(
                ['role_id' => $roleId],
                ['role_name' => Str::title(str_replace('-', ' ', $roleId))],
            );

            Hero::query()->updateOrCreate(
                ['hero_id' => $heroId],
                [
                    'role_id' => $roleId,
                    'hero_name' => $heroName,
                    'portrait' => is_string($portrait) && $portrait !== '' ? $portrait : null,
                ],
            );

            $synced++;
        }

        return $synced;
    }
}
