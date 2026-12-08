<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Report;
use App\Jobs\CreateReportJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Запускається щоп'ятниці о 20:00
Schedule::call(function () {
    $filters = [
        'start_date' => now()->subWeek()->toDateString(),
        'end_date'   => now()->toDateString(),
        'status'     => '', // порожній рядок — вивантажить усі статуси (або вкажіть 'completed' / 'paid')
        'silent'     => true, // Позначаємо, що це фоновий запуск без WebSocket
    ];

    $report = Report::create([
        'status'      => 'pending',
        'progress'    => 0,
        'parsed_data' => [], // початкове значення, яке потім перезапишеться на ['file_path' => ...]
    ]);

    CreateReportJob::dispatch($report, $filters);

})->weeklyOn(5, '20:00') // Щоп'ятниці о 20:00
->timezone('Europe/Kyiv')
    ->name('weekly-friday-report')
    ->withoutOverlapping();
