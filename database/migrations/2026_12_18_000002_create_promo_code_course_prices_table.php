<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_code_course_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained('promo_codes')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->unsignedBigInteger('price_rwf');
            $table->timestamps();

            $table->unique(['promo_code_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_code_course_prices');
    }
};
