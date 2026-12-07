<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each administrator is assigned to exactly ONE organizational unit that
 * matches their role. Parent units are always derived through relationships,
 * so a user's scope automatically follows approved transfers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('tawi_admin')->after('password')->index();
            $table->foreignId('diocese_id')->nullable()->after('role')->constrained('dioceses')->nullOnDelete();
            $table->foreignId('jimbo_id')->nullable()->after('diocese_id')->constrained('majimbo')->nullOnDelete();
            $table->foreignId('tawi_id')->nullable()->after('jimbo_id')->constrained('tawis')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tawi_id');
            $table->dropConstrainedForeignId('jimbo_id');
            $table->dropConstrainedForeignId('diocese_id');
            $table->dropColumn('role');
        });
    }
};
