<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('price_tzs')->default(650000)->after('price_kes');
        });

        Schema::table('promo_code_course_prices', function (Blueprint $table) {
            $table->unsignedBigInteger('price_tzs')->nullable()->after('price_kes');
        });

        // Update existing courses with Kenya (KES) and Tanzania (TZS) regular fees
        DB::table('courses')
            ->where('slug', 'lashes-artistry')
            ->orWhere('name', 'like', '%Lash%')
            ->update([
                'price_kes' => 30000,
                'price_tzs' => 650000,
            ]);

        DB::table('courses')
            ->where('slug', 'pro-makeup')
            ->orWhere('name', 'like', '%Makeup%')
            ->update([
                'price_kes' => 25000,
                'price_tzs' => 550000,
            ]);
    }

    public function down(): void
    {
        Schema::table('promo_code_course_prices', function (Blueprint $table) {
            $table->dropColumn('price_tzs');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('price_tzs');
        });
    }
};
