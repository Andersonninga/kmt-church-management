<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Controlled transfer requests. Every party is a real foreign key:
 *  - unit_type = 'jimbo': jimbo_id moves from from_diocese_id to to_diocese_id
 *  - unit_type = 'tawi' : tawi_id moves from from_jimbo_id to to_jimbo_id
 *    (from/to_diocese_id are stored as context of the two Majimbo)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('unit_type', 10)->index();

            $table->foreignId('jimbo_id')->nullable()->constrained('majimbo')->restrictOnDelete();
            $table->foreignId('tawi_id')->nullable()->constrained('tawis')->restrictOnDelete();

            $table->foreignId('from_diocese_id')->nullable()->constrained('dioceses')->restrictOnDelete();
            $table->foreignId('to_diocese_id')->nullable()->constrained('dioceses')->restrictOnDelete();
            $table->foreignId('from_jimbo_id')->nullable()->constrained('majimbo')->restrictOnDelete();
            $table->foreignId('to_jimbo_id')->nullable()->constrained('majimbo')->restrictOnDelete();

            $table->text('reason');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('requested_at');

            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('transferred_at')->nullable(); // actual transfer date

            $table->timestamps();

            $table->index(['unit_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_transfers');
    }
};
