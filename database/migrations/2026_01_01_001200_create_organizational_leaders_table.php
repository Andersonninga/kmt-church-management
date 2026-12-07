<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_leaders', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->index(); // national | diocese | jimbo | tawi
            $table->string('leaderable_type', 30)->nullable();
            $table->unsignedBigInteger('leaderable_id')->nullable();

            $table->string('full_name', 150);
            $table->string('title', 100);
            $table->string('department', 120)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['leaderable_type', 'leaderable_id'], 'org_leaders_leaderable_index');
            $table->index(['level', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizational_leaders');
    }
};
