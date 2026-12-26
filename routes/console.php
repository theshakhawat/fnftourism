<?php

use App\Models\Visitor;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete visitor statistics older than config('visitors.keep_months').
Schedule::command('model:prune', ['--model' => [Visitor::class]])->daily();
