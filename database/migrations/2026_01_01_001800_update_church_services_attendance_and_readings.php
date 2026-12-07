<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('church_services', function (Blueprint $table) {
            $table->unsignedInteger('attendance_adults')->default(0)->after('scripture_reading');
            $table->string('first_reading', 200)->nullable()->after('preacher');
            $table->string('second_reading', 200)->nullable()->after('first_reading');
            $table->string('sermon', 200)->nullable()->after('second_reading');
        });
    }

    public function down(): void
    {
        Schema::table('church_services', function (Blueprint $table) {
            $table->dropColumn(['attendance_adults', 'first_reading', 'second_reading', 'sermon']);
        });
    }
};
