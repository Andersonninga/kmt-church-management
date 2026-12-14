<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Self-service registration ("Continue with Google") used to create a fully
 * active administrator immediately, so anyone with a Google account could
 * claim a Dayosisi/Jimbo/Tawi. New self-registrations now wait for an
 * administrator whose scope covers the requested unit.
 *
 * Every account that already exists is treated as approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->index()->after('is_active');
            $table->timestamp('approval_decided_at')->nullable()->after('approval_status');
            $table->foreignId('approval_decided_by')->nullable()->after('approval_decided_at')
                ->constrained('users')->nullOnDelete();
            $table->string('approval_note', 500)->nullable()->after('approval_decided_by');
        });

        DB::table('users')->update(['approval_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approval_decided_by');
            $table->dropColumn(['approval_status', 'approval_decided_at', 'approval_note']);
        });
    }
};
