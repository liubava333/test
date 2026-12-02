<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReportStatusUpdatedVuex implements ShouldBroadcast {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $reportId,
        public string $status,
        public int $progress,
        public array $parsedData = [] // Добавляем массив данных
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('reports.' . $this->reportId)];
    }

    public function broadcastAs(): string
    {
        return 'report.status';
    }

    /**
     * Данные, которые улетят во Vue через WebSockets
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->reportId,
            'status' => $this->status,
            'progress' => $this->progress,
            'parsed_data' => $this->parsedData, // Фронтенд поймает их здесь
        ];
    }
}
