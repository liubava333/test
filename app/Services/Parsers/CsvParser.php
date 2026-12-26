<?php

namespace App\Services\Parsers;
use App\Contracts\FileParserInterface;
use RuntimeException;

class CsvParser implements FileParserInterface
{
    public function parse(string $absolutePath): array
    {
        if (($handle = fopen($absolutePath, 'r')) === false) {
            throw new RuntimeException('Не вдалося відкрити CSV файл');
        }

        $dataArray = [];
        // Пропускаємо заголовки
        fgetcsv($handle, null, ',');

        // Читаємо рядки будь-якої довжини (передаємо null замість 1000)
        while (($rowColumns = fgetcsv($handle, null, ',')) !== false) {
            $dataArray[] = $rowColumns;
        }

        fclose($handle);

        return $dataArray;
    }
}

