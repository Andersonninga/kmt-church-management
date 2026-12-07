<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Minimal Tawi-level financial register - linked through tawi_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tawi_id')->constrained('tawis')->restrictOnDelete();
            $table->string('type', 10)->index(); // income | expense
            $table->string('category', 80)->index();
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date')->index();
            $table->string('reference', 80)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tawi_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
