<?php

use App\Console\Commands\PruneExpiredCacheCommand;
use App\Console\Commands\PurgeExpiredDataCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(PurgeExpiredDataCommand::class)->daily();
Schedule::command(PruneExpiredCacheCommand::class)->hourly();
