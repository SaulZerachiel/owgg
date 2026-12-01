<?php

namespace App\Http\Controllers;

use App\Models\Hero;
use App\Models\User;
use App\Services\HeroPortraitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeroPortraitController extends Controller
{
    public function show(
        Request $request,
        string $playerId,
        string $heroId,
        HeroPortraitService $portraits,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User && $user->battletag === $playerId, 404);

        $hero = Hero::query()->findOrFail($heroId);

        return response()->json([
            'portrait' => $portraits->portrait($hero),
        ]);
    }
}
