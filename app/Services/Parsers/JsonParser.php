<?php

namespace App\Services\Parsers;
use App\Contracts\FileParserInterface;
use RuntimeException;

class JsonParser implements FileParserInterface
{
    public function parse(string $absolutePath): array
    {
        $content = file_get_contents($absolutePath);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new RuntimeException('Невалідний JSON файл');
        }

        return $data;
    }
}
