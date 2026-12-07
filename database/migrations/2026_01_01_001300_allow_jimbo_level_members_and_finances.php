<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allows Majimbo without Matawi to register members and record financial
 * transactions directly under the Jimbo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->foreignId('tawi_id')->nullable()->change();
            $table->foreignId('jimbo_id')->nullable()->after('tawi_id')->constrained('majimbo')->restrictOnDelete();
            $table->index(['jimbo_id', 'is_active']);
        });

        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->foreignId('tawi_id')->nullable()->change();
            $table->foreignId('jimbo_id')->nullable()->after('tawi_id')->constrained('majimbo')->restrictOnDelete();
            $table->index(['jimbo_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jimbo_id');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jimbo_id');
        });
    }
};
