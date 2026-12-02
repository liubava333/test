<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_shops', function (Blueprint $table) {
            // Додаємо user_id (nullable, якщо раптом будуть гостьові замовлення)
            // constrained() автоматично прив'яже до id в таблиці users
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();

            // Додаємо stripe_session_id (nullable, бо з'являється після створення сесії)
            $table->string('stripe_session_id')
                ->nullable()
                ->index()
                ->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('order_shops', function (Blueprint $table) {
            // При відкаті міграції спочатку видаляємо зовнішній ключ, потім самі колонки
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'stripe_session_id']);
        });
    }
};
