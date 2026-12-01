<?php

namespace App\Console\Commands;

use App\Services\HeroPortraitService;
use Illuminate\Console\Command;

class SyncHeroPortraits extends Command
{
    protected $signature = 'heroes:sync-portraits';

    protected $description = 'Sync OverFast hero names and portrait URLs into the database';

    public function handle(HeroPortraitService $portraits): int
    {
        $synced = $portraits->sync();

        $this->info("Synced portraits for {$synced} heroes.");

        return self::SUCCESS;
    }
}
