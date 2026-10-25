<?php

use App\Models\Inquiry;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:prune-orphaned-property-images')->daily();
Schedule::command('model:prune', ['--model' => [Inquiry::class]])->daily();
