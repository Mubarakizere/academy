<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('weflexfy');
            $table->string('currency', 3)->default('RWF');
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('initiating')->index();
            $table->string('request_token')->nullable()->unique();
            $table->string('payment_reference')->nullable()->unique();
            $table->json('transfers')->nullable();
            $table->text('iframe_url')->nullable();
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
