<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_departments', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->index(); // national | diocese | jimbo | tawi
            $table->string('departmentable_type', 30)->nullable();
            $table->unsignedBigInteger('departmentable_id')->nullable();

            $table->string('name', 150);
            $table->string('code', 30)->nullable();
            $table->string('leader_name', 150)->nullable();
            $table->string('leader_phone', 30)->nullable();
            $table->string('leader_email', 150)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['departmentable_type', 'departmentable_id'], 'org_depts_departmentable_index');
            $table->index(['level', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_departments');
    }
};
