<?php
namespace App\Contracts;

interface FileParserInterface
{
    public function parse(string $absolutePath): array;
}
