<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->unique()->constrained('budgets')->cascadeOnDelete();
            $table->boolean('rollover_enabled')->default(false);
            $table->decimal('rollover_cap', 15, 2)->nullable();
            $table->unsignedTinyInteger('warning_threshold_pct')->default(80);
            $table->unsignedTinyInteger('exceeded_threshold_pct')->default(100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_rules');
    }
};
