<?php
namespace App\Providers;

use App\Services\CloudDataParser;
use App\Services\DataParserInterface;
use Illuminate\Support\ServiceProvider;

class ParserServiceProvider extends ServiceProvider {
    /**
     * Регистрируем связи в сервис-контейнере.
     */
    public function register(): void
    {
        // Когда Laravel или разработчик попросит DataParserInterface,
        // контейнер автоматически создаст и вернет CloudDataParser.
        $this->app->bind(DataParserInterface::class, CloudDataParser::class);
    }
}
