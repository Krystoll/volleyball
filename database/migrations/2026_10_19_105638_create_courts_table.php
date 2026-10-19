<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            // внешний ключ на court_types.id; при удалении типа удалятся и его площадки
            $table->foreignId('court_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();            // nullable: можно оставить пустым
            $table->unsignedInteger('max_players');             // вместимость (игроков)
            $table->decimal('price_per_hour', 8, 2);            // деньги: 8 цифр всего, 2 после запятой
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};
