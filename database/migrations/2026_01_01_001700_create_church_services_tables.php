<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('church_services', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->index(); // jimbo | tawi
            $table->string('serviceable_type', 30);
            $table->unsignedBigInteger('serviceable_id');

            $table->date('service_date')->index();
            $table->string('service_name', 150);
            $table->string('preacher', 150)->nullable();
            $table->string('scripture_reading', 200)->nullable();

            // Attendance (Idadi ya watu)
            $table->unsignedInteger('attendance_men')->default(0);
            $table->unsignedInteger('attendance_women')->default(0);
            $table->unsignedInteger('attendance_youth')->default(0);
            $table->unsignedInteger('attendance_children')->default(0);
            $table->unsignedInteger('attendance_total')->default(0);

            // Announcements (Matangazo ya siku)
            $table->text('announcements')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['serviceable_type', 'serviceable_id'], 'church_services_serviceable_index');
        });

        Schema::create('service_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_service_id')->constrained('church_services')->cascadeOnDelete();
            $table->string('offering_type', 100);
            $table->decimal('amount', 15, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_offerings');
        Schema::dropIfExists('church_services');
    }
};
