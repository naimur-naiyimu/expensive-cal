<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('to_wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->dateTime('occurred_at');
            $table->string('note', 500)->nullable();
            $table->string('idempotency_key', 64);
            $table->unsignedBigInteger('guest_import_batch_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['user_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfers');
    }
};
