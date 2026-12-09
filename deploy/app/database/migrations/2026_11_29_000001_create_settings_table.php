<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->char('currency_code', 3)->default('BDT');
            $table->enum('theme', ['light', 'dark', 'system'])->default('system');
            $table->enum('week_starts_on', ['saturday', 'sunday', 'monday'])->default('saturday');
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->boolean('show_zero_decimals')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
