<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_contracts', 'internship_subtype')) {
                $table->string('internship_subtype', 32)->nullable();
            }
            if (! Schema::hasColumn('employee_contracts', 'institution_name')) {
                $table->string('institution_name', 150)->nullable();
            }
            if (! Schema::hasColumn('employee_contracts', 'attachment_letter_document_id')) {
                $table->foreignId('attachment_letter_document_id')->nullable()->constrained('employee_documents')->nullOnDelete();
            }
            if (! Schema::hasColumn('employee_contracts', 'stipend_mode')) {
                $table->boolean('stipend_mode')->default(false);
            }
            if (! Schema::hasColumn('employee_contracts', 'pay_basis')) {
                $table->string('pay_basis', 20)->default('monthly');
            }
            if (! Schema::hasColumn('employee_contracts', 'piece_unit_label')) {
                $table->string('piece_unit_label', 40)->nullable();
            }
            if (! Schema::hasColumn('employee_contracts', 'piece_default_rate')) {
                $table->decimal('piece_default_rate', 12, 2)->nullable();
            }
        });

        if (! Schema::hasTable('piece_work_logs')) {
            Schema::create('piece_work_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('work_date');
                $table->string('period', 7)->index();
                $table->string('unit_label', 40);
                $table->decimal('quantity', 12, 2);
                $table->decimal('rate_per_unit', 12, 2);
                $table->decimal('hours_worked', 8, 2)->default(0);
                $table->decimal('total_amount', 14, 2);
                $table->string('notes', 255)->nullable();
                $table->string('status', 20)->default('pending');
                $table->foreignId('payroll_run_id')->nullable()->constrained('payroll_runs')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index(['company_profile_id', 'period', 'status']);
                $table->index(['employee_id', 'period', 'status']);
            });
        }

        Schema::table('contractors', function (Blueprint $table) {
            if (! Schema::hasColumn('contractors', 'engagement_type')) {
                $table->string('engagement_type', 32)->default('individual_consultant');
            }
            if (! Schema::hasColumn('contractors', 'contract_end_date')) {
                $table->date('contract_end_date')->nullable();
            }
            if (! Schema::hasColumn('contractors', 'whatsapp_phone')) {
                $table->string('whatsapp_phone', 30)->nullable();
            }
            if (! Schema::hasColumn('contractors', 'has_own_tpin')) {
                $table->boolean('has_own_tpin')->default(false);
            }
            if (! Schema::hasColumn('contractors', 'provides_own_tools')) {
                $table->boolean('provides_own_tools')->default(false);
            }
            if (! Schema::hasColumn('contractors', 'invoice_based')) {
                $table->boolean('invoice_based')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piece_work_logs');

        Schema::table('employee_contracts', function (Blueprint $table) {
            if (Schema::hasColumn('employee_contracts', 'attachment_letter_document_id')) {
                $table->dropConstrainedForeignId('attachment_letter_document_id');
            }
            foreach (['internship_subtype', 'institution_name', 'stipend_mode', 'pay_basis', 'piece_unit_label', 'piece_default_rate'] as $col) {
                if (Schema::hasColumn('employee_contracts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('contractors', function (Blueprint $table) {
            foreach (['engagement_type', 'contract_end_date', 'whatsapp_phone', 'has_own_tpin', 'provides_own_tools', 'invoice_based'] as $col) {
                if (Schema::hasColumn('contractors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
