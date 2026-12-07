<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizational_projects', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->index(); // national | diocese | jimbo | tawi
            $table->string('projectable_type', 30)->nullable();
            $table->unsignedBigInteger('projectable_id')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('organizational_departments')->nullOnDelete();

            $table->string('name', 150);
            $table->string('code', 30)->nullable();
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 15, 2)->default(0);
            $table->string('status', 30)->default('active')->index(); // planned | active | completed | suspended
            $table->string('manager_name', 150)->nullable();
            $table->string('manager_phone', 30)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['projectable_type', 'projectable_id'], 'org_projects_projectable_index');
            $table->index(['level', 'status']);
        });

        Schema::create('project_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('organizational_projects')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->date('activity_date')->index();
            $table->string('status', 30)->default('completed'); // planned | in_progress | completed
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('organizational_projects')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('received_date')->index();
            $table->string('source', 150);
            $table->string('reference', 80)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_revenues');
        Schema::dropIfExists('project_activities');
        Schema::dropIfExists('organizational_projects');
    }
};
