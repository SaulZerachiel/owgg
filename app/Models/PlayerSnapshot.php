<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $player_id
 * @property Carbon $week_start
 * @property array<string, mixed> $data
 */
class PlayerSnapshot extends Model
{
    protected $fillable = [
        'player_id',
        'week_start',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'data' => 'array',
        ];
    }

    /** @return BelongsTo<Profile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'player_id', 'player_id');
    }
}
