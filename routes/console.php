<?php

use App\Services\Caching\ResponseCacheVersionPruner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cache:prune-response-version-keys', function () {
    $pruned = app(ResponseCacheVersionPruner::class)->prune();

    $this->components->info("Pruned {$pruned} orphaned response cache version key(s).");
})->purpose('Prune orphaned response cache version keys');
