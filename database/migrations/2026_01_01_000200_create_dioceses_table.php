<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dioceses', function (Blueprint $table) {
            $table->id();
            // Unique across ALL rows (including soft-deleted) so a Diocese
            // code can never be registered twice.
            $table->string('code', 30)->unique();
            $table->string('name', 150)->unique();

            // Geography & contacts
            $table->string('location')->nullable();
            $table->string('region', 100)->index();
            $table->string('district', 100)->index();
            $table->text('physical_address')->nullable();
            $table->string('postal_address', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Bishop / responsible leader
            $table->string('leader_name', 150)->nullable();
            $table->string('leader_title', 100)->nullable();
            $table->string('leader_phone', 30)->nullable();
            $table->string('leader_email', 150)->nullable();

            $table->date('registration_date');

            // Status
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('status_reason', 500)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dioceses');
    }
};
