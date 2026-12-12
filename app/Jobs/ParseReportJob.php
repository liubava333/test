<?php

namespace App\Jobs;

use App\Events\ReportStatusUpdated;
use App\Models\Report;
use App\Services\Parsers\ParserFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ParseReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Report $report,
        public string $filePath
    ) {}

    public function handle(ParserFactory $parserFactory): void
    {
        try {
            if (!Storage::exists($this->filePath)) {
                throw new RuntimeException("Файл не знайдено: {$this->filePath}");
            }

            $extension = pathinfo($this->filePath, PATHINFO_EXTENSION);
            $absolutePath = Storage::path($this->filePath);

            // === ЭТАП 1: ПАРСИНГ (Без жодного if!) ===
            $parser = $parserFactory->make($extension);
            $dataArray = $parser->parse($absolutePath);

            // === ЭТАП 2: ОБЩАЯ ЛОГИКА ОБРАБОТКИ ===
            $totalRows = count($dataArray);
            $dummyParsedItems = [];
            $i = 0;
            $lastLoggedProgress = 0;
            $step = 5;

            foreach ($dataArray as $key => $item) {
                $i++;

                if (count($dummyParsedItems) < 10) {
                    $dummyParsedItems[] = [
                        // Якщо ключ числовий (як у CSV), ставимо порядковий номер $i
                        'row' => is_int($key) ? $i : $key,
                        'data' => json_encode($item, JSON_UNESCAPED_UNICODE),
                    ];
                }

                if ($totalRows > 0) {
                    $currentProgress = min(100, intval(($i / $totalRows) * 100));

                    if (($currentProgress >= $lastLoggedProgress + $step) || $i === $totalRows) {
                        $isFinal = ($i === $totalRows);
                        $status = $isFinal ? 'completed' : 'processing';

                        $this->report->update([
                            'progress' => $currentProgress,
                            'status' => $status,
                            'parsed_data' => $isFinal ? $dummyParsedItems : $this->report->parsed_data
                        ]);

                        $lastLoggedProgress = $currentProgress;
                        event(new ReportStatusUpdated(
                            $this->report->id,
                            $status,
                            $currentProgress,
                            $isFinal ? $dummyParsedItems : []
                        ));
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Ошибка в ParseReportJob: ' . $e->getMessage(), [
                'report_id' => $this->report->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $this->report->update([
                'status' => 'error',
                // Оскільки в Report є $casts для parsed_data, передаємо масив напряму
                'parsed_data' => ['error' => $e->getMessage()]
            ]);

            throw $e;
        } finally {
            // Блок finally виконається завжди: і при успіху, і при помилці
            // Більше не треба дублювати Storage::delete() в кожному if
            if (Storage::exists($this->filePath)) {
                Storage::delete($this->filePath);
            }
        }
    }
}
