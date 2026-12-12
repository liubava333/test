<?php

namespace App\Services\Parsers;

use App\Contracts\FileParserInterface;
use InvalidArgumentException;

class ParserFactory
{
    public function make(string $extension): FileParserInterface
    {
        return match (strtolower($extension)) {
            'json' => new JsonParser(),
            'csv'  => new CsvParser(),
            default => throw new InvalidArgumentException("Формат {$extension} не підтримується"),
        };
    }
}
