<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_code_course_prices', function (Blueprint $table) {
            $table->unsignedBigInteger('price_kes')->nullable()->after('price_rwf');
        });
    }

    public function down(): void
    {
        Schema::table('promo_code_course_prices', function (Blueprint $table) {
            $table->dropColumn('price_kes');
        });
    }
};
