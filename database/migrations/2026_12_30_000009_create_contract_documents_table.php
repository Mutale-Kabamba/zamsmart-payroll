<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Written contracts of employment, signed electronically by the employee in the portal.
        Schema::create('contract_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft | sent | accepted | declined | void
            $table->json('particulars');
            $table->string('pdf_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_name')->nullable();
            $table->string('accepted_ip', 45)->nullable();
            $table->string('accepted_user_agent', 255)->nullable();
            $table->text('declined_reason')->nullable();
            $table->date('commissioner_notice_due')->nullable();
            $table->date('commissioner_notified_at')->nullable();
            $table->string('commissioner_reference', 100)->nullable();
            $table->timestamps();

            $table->index(['company_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_documents');
    }
};
