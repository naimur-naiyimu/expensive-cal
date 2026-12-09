<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->unsignedBigInteger('recurrence_rule_id')->nullable();
            $table->unsignedBigInteger('guest_import_batch_id')->nullable()->index();
            $table->enum('type', ['income', 'expense']);
            $table->decimal('amount', 15, 2);
            $table->dateTime('occurred_at');
            $table->date('occurrence_date')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('idempotency_key', 64);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'idempotency_key']);
            $table->unique(['recurrence_rule_id', 'occurrence_date']);
            $table->index(['user_id', 'occurred_at']);
            $table->index(['user_id', 'wallet_id', 'occurred_at']);
            $table->index(['user_id', 'category_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
