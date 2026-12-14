<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('courts', function (Blueprint $table) {
            $table->unsignedSmallInteger('balls_stock')->default(0);
            $table->decimal('ball_price', 10, 2)->default(0);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedSmallInteger('balls_count')->default(0);
            $table->decimal('ball_unit_price', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['balls_count', 'ball_unit_price']);
        });
        Schema::table('courts', function (Blueprint $table) {
            $table->dropColumn(['balls_stock', 'ball_price']);
        });
    }
};
