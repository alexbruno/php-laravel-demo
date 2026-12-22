<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->bigInteger('amount_cents');
            $table->bigInteger('balance_after_cents');
            $table->string('description')->nullable();
            $table->string('reference', 36)->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['account_id', 'idempotency_key']);
            $table->index(['account_id', 'created_at']);
            $table->index('reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
