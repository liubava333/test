<?php
namespace App\Jobs;

use App\Events\ReportStatusUpdated;
use App\Models\Report;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    // Сделаем свойство public для избежания проблем сериализации в PHP
    public $report; // щоб знати report_id
    public $filePath; // щоб узнати путь файла

    public function __construct(Report $report, string $filePath) {
        $this->report = $report;
        $this->filePath = $filePath;
    }

    public function handle(): void
    {
        try {
            // Проверяем, существует ли файл в хранилище storage private/uploads
            if (!Storage::exists($this->filePath)) {
                $this->report->update(['status' => 'error']);
                return;
            }
            $extension = pathinfo($this->filePath, PATHINFO_EXTENSION);
            $absolutePath = Storage::path($this->filePath);

            // Проверяем, что формат поддерживается
            if (!in_array($extension, ['json', 'csv'])) {
                $this->report->update(['status' => 'error']);
                Storage::delete($this->filePath);
                return;
            }

            $dataArray = [];

            // === ЭТАП 1: ПАРСИНГ ФАЙЛА В ЕДИНЫЙ МАССИВ ===
            if ($extension === 'json') {
                $jsonContent = Storage::get($this->filePath);
                $dataArray = json_decode($jsonContent, true);

                // Если JSON невалидный — выходим с ошибкой
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($dataArray)) {
                    Report::where('id', $this->report->id)->update(['status' => 'error']);
                    Storage::delete($this->filePath);
                    return;
                }
            }

            if ($extension === 'csv') {
                if (($handle = fopen($absolutePath, 'r')) !== false) {
                    // Пропускаем заголовки (хедеры)
                    $headers = fgetcsv($handle, 1000, ",");

                    // Читаем все строки и собираем в массив
                    while (($rowColumns = fgetcsv($handle, 1000, ",")) !== false) {
                        $dataArray[] = $rowColumns;
                    }
                    fclose($handle);
                }
            }

            // === ЭТАП 2: ОБЩАЯ ЛОГИКА ОБРАБОТКИ (Для JSON и CSV) ===
            $totalRows = count($dataArray);
            $dummyParsedItems = [];
            $i = 0;
            $lastLoggedProgress = 0;
            $step = 5; // Будем обновлять прогресс каждые 5%

            foreach ($dataArray as $key => $item) {
                $i++;

                // Для CSV ключ $key будет числом (0, 1, 2), для JSON — числом или строковым ключом
                if (count($dummyParsedItems) < 10) {
                    $dummyParsedItems[] = [
                        'row' => $extension === 'csv' ? $i : $key,
                        'data' => json_encode($item, JSON_UNESCAPED_UNICODE),
                    ];
                }

                // Расчет и обновление прогресс-бара через сокеты
                if ($totalRows > 0) {
                    $currentProgress = min(100, intval(($i / $totalRows) * 100));

                    if (($currentProgress >= $lastLoggedProgress + $step) || $i === $totalRows) {
                        $isFinal = ($i === $totalRows);
                        $status = $isFinal ? 'completed' : 'processing';
                        $this->report->update([
                            'progress' => $currentProgress,
                            'status' => $status,
                         // Если это финал — сразу пишем и данные, чтобы не делать апдейт ниже
                            'parsed_data' => $isFinal ? $dummyParsedItems : $this->report->parsed_data
                        ]);
                        $lastLoggedProgress = $currentProgress;
                        event(new ReportStatusUpdated($this->report->id, $status, $currentProgress,$isFinal ? $dummyParsedItems : []));
                    }
                }
            }

            // Удаляем временный файл в самом конце
            Storage::delete($this->filePath);
        } catch (\Throwable $e) {
                Log::error('Критическая ошибка в ProcessReportJob: ' . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString()
                ]);

                // Обновляем статус в базе, чтобы фронтенд вывел ошибку, а не зависал на processing
                Report::where('id', $this->report->id)->update([
                    'status' => 'error',
                    'parsed_data' => json_encode(['error' => $e->getMessage()])
                ]);

                // Перевыбрасываем ошибку, чтобы Laravel зафиксировал fail в failed_jobs
                throw $e;
            }
    }
}
