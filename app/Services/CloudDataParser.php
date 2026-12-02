<?php
namespace App\Services;

use App\Services\Contracts\DataParserInterface;
use App\Models\Report;
use App\Events\ReportStatusUpdated;
use Illuminate\Support\Facades\Storage;

class CloudDataParser implements DataParserInterface {

    public function parse(array $dataArray, int $reportId, string $extension): void
    {
        $report = Report::find($reportId);
        $totalRows = count($dataArray);
        $dummyParsedItems = [];
        $i = 0;
        $lastLoggedProgress = 0;
        $step = 5;

        foreach ($dataArray as $key => $item) {
            $i++;

            if (count($dummyParsedItems) < 10) {
                $dummyParsedItems[] = [
                    'row' => $extension === 'csv' ? $i : $key,
                    'data' => json_encode($item, JSON_UNESCAPED_UNICODE),
                ];
            }

            if ($totalRows > 0) {
                $currentProgress = min(100, intval(($i / $totalRows) * 100));

                if (($currentProgress >= $lastLoggedProgress + $step) || $i === $totalRows) {
                    $isFinal = ($i === $totalRows);
                    $status = $isFinal ? 'completed' : 'processing';

                    $report->update([
                        'progress' => $currentProgress,
                        'status' => $status,
                        'parsed_data' => $isFinal ? $dummyParsedItems : $report->parsed_data
                    ]);

                    $lastLoggedProgress = $currentProgress;

                    // Важно: передаем $dummyParsedItems четвертым параметром при финале
                    event(new ReportStatusUpdated(
                        $report->id,
                        $status,
                        $currentProgress,
                        $isFinal ? $dummyParsedItems : []
                    ));
                }
            }
        }
    }
}
