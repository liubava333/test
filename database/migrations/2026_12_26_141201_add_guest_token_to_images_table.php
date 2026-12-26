<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            // Додаємо поле guest_token (nullable та з індексом для швидкого пошуку)
            $table->string('guest_token', 64)->nullable()->index()->after('user_id');

            // Якщо поле user_id раніше було обов'язковим, розкоментуйте рядок нижче:
             $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex(['guest_token']);
            $table->dropColumn('guest_token');
        });
    }
};
