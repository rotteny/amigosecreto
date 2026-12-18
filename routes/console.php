<?php

use App\Console\Commands\PurgeExpiredGroupsCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(PurgeExpiredGroupsCommand::class)->daily();
