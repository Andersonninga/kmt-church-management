<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('majimbo', function (Blueprint $table) {
            $table->id();
            // A Jimbo can never exist without a parent Diocese.
            $table->foreignId('diocese_id')->constrained('dioceses')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);

            $table->string('location')->nullable();
            $table->string('region', 100)->index();
            $table->string('district', 100)->index();
            $table->text('physical_address')->nullable();
            $table->string('postal_address', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Jimbo leader
            $table->string('leader_name', 150)->nullable();
            $table->string('leader_title', 100)->nullable();
            $table->string('leader_phone', 30)->nullable();
            $table->string('leader_email', 150)->nullable();

            $table->date('registration_date');

            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('status_reason', 500)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['diocese_id', 'is_active']);
            $table->index(['diocese_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('majimbo');
    }
};
