<?php
namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use Illuminate\Http\Request;
use App\Models\Report;
use App\Jobs\CreateReportJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function generate(ReportRequest $request): JsonResponse
    {
        $report = Report::create([
            'status' => 'pending',
            'type' => 'export'
        ]);

        CreateReportJob::dispatch($report, $request->validated());

        return response()->json($report);
    }

    public function download(int $id): BinaryFileResponse
    {
        $report = Report::findOrFail($id);
        $filePath = $report->parsed_data['file_path'] ?? null;

        if (!$filePath || !Storage::disk('local')->exists($filePath)) {
            abort(404, 'Файл отчета не найден.');
        }

        // Получаем полный абсолютный путь к файлу на сервере
        // (он автоматически вернет путь с учетом папки /private/)
        $absolutePath = Storage::disk('local')->path($filePath);

        // Отдаем файл как BinaryFileResponse и безопасно удаляем его после отправки
        return response()->download($absolutePath)->deleteFileAfterSend(true);
    }
}
