<?php
namespace App\Services;

interface DataParserInterface {
    public function parse(array $data, int $reportId, string $extension): void;
}
