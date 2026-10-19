<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void // up() выполняется при migrate
    {
        Schema::create('court_types', function (Blueprint $table) {
            $table->id();                       // автоинкрементный первичный ключ id
            $table->string('name')->unique();   // строка, значения не повторяются
            $table->timestamps();               // created_at и updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('court_types');
    }
};
