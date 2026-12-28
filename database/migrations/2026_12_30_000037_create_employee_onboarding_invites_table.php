<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_onboarding_invites')) {
            Schema::create('employee_onboarding_invites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('token', 80)->unique();
                $table->string('first_name', 100)->nullable();
                $table->string('last_name', 100)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('job_title', 100)->nullable();
                $table->string('department', 100)->nullable();
                $table->decimal('basic_salary', 14, 2)->nullable();
                $table->string('status', 20)->default('pending'); // pending | submitted | activated | expired
                $table->json('payload')->nullable();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->timestamp('expires_at');
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->timestamps();

                $table->index(['company_profile_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_onboarding_invites');
    }
};
