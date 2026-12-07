<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable organizational history (append-only).
 *
 * diocese_id / jimbo_id record the organizational lineage AT THE TIME of the
 * event, so historical ownership is preserved even after transfers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_history', function (Blueprint $table) {
            $table->id();
            $table->morphs('historable', 'org_history_historable_index');
            $table->string('event', 50)->index();
            $table->string('description', 500);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->foreignId('diocese_id')->nullable()->constrained('dioceses')->nullOnDelete();
            $table->foreignId('jimbo_id')->nullable()->constrained('majimbo')->nullOnDelete();
            $table->foreignId('transfer_id')->nullable()->constrained('organizational_transfers')->nullOnDelete();

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_history');
    }
};
