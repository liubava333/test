<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Contracts\DataParserInterface;
use App\Services\CloudDataParser;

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
