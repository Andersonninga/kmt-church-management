<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('church_service_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_service_id')->constrained('church_services')->cascadeOnDelete();
            $table->string('category', 30)->index();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('first_name', 80);
            $table->string('middle_name', 80)->nullable();
            $table->string('last_name', 80);
            $table->string('gender', 10)->default('male');
            $table->string('phone', 30)->nullable();
            $table->string('origin', 200)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('church_service_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_service_id')->constrained('church_services')->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->string('caption', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('church_service_photos');
        Schema::dropIfExists('church_service_people');
    }
};
