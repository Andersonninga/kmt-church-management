<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('membership_origin', 40)->nullable()->after('joined_on');
            $table->string('membership_origin_other', 200)->nullable()->after('membership_origin');
            $table->string('skills', 255)->nullable()->after('membership_origin_other');
            $table->string('employment_status', 40)->nullable()->after('skills');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['membership_origin', 'membership_origin_other', 'skills', 'employment_status']);
        });
    }
};
