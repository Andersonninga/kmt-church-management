<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_leaders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('organizational_departments')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->string('title', 100);
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_leaders');
    }
};
