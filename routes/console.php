<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Старые сессии и их демонстрационные записи удаляются каскадно.
Artisan::command('demo:prune', function (): void {
    $deleted = DB::table('workspaces')->where('created_at', '<', now()->subDays(2))->delete();
    $this->info("Expired workspaces: {$deleted}");
});
Schedule::command('demo:prune')->daily();
