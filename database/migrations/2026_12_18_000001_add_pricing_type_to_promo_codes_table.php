<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->string('discount_type', 20)->default('percent')->after('influencer_id');
            $table->unsignedBigInteger('fixed_price')->nullable()->after('discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'fixed_price']);
        });
    }
};
