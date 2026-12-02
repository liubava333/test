<?php
namespace App\Services\Contracts;

interface DataParserInterface {
    public function parse(array $data, int $reportId, string $extension): void;
}
