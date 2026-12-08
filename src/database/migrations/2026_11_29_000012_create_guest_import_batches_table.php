<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key', 64);
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->unsignedInteger('wallets_imported')->default(0);
            $table->unsignedInteger('categories_imported')->default(0);
            $table->unsignedInteger('transactions_imported')->default(0);
            $table->unsignedInteger('transfers_imported')->default(0);
            $table->string('error_summary', 500)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreign('guest_import_batch_id')
                    ->references('id')
                    ->on('guest_import_batches')
                    ->nullOnDelete();
            });
            Schema::table('transfers', function (Blueprint $table) {
                $table->foreign('guest_import_batch_id')
                    ->references('id')
                    ->on('guest_import_batches')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropForeign(['guest_import_batch_id']);
            });
            Schema::table('transfers', function (Blueprint $table) {
                $table->dropForeign(['guest_import_batch_id']);
            });
        }

        Schema::dropIfExists('guest_import_batches');
    }
};
