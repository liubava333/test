<?php
namespace App\Jobs;

use App\Services\DataParserInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessReportVuexJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected int $reportId,
        protected array $dataArray,
        protected string $extension
    ) {}

    /**
     * Laravel автоматически вызовет метод из контейнера (Type-hinting)
     */
    public function handle(DataParserInterface $parser): void
    {
        $parser->parse($this->dataArray, $this->reportId, $this->extension);
    }
}
