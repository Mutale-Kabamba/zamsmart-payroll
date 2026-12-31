<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'next_of_kin_name')) {
                $table->string('next_of_kin_name', 150)->nullable();
            }
            if (! Schema::hasColumn('employees', 'next_of_kin_phone')) {
                $table->string('next_of_kin_phone', 40)->nullable();
            }
            if (! Schema::hasColumn('employees', 'next_of_kin_relationship')) {
                $table->string('next_of_kin_relationship', 60)->nullable();
            }
        });

        if (! Schema::hasTable('disciplinary_records')) {
            Schema::create('disciplinary_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('incident_date');
                $table->string('action_type', 40); // verbal_warning | written_warning | final_warning | suspension | hearing | other
                $table->string('summary', 255);
                $table->text('details')->nullable();
                $table->unsignedSmallInteger('unpaid_suspension_days')->default(0);
                $table->string('status', 20)->default('open'); // open | resolved | appealed
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['company_profile_id', 'employee_id']);
            });
        }

        // Seed the 5 survey contributors (excluding Tina Ngindu Likonge).
        $contributors = [
            [
                'name' => 'Katongo Mabengwa',
                'role_title' => 'Human Resource Personnel',
                'organization' => 'Logistics',
                'category' => 'hr_finance',
                'contribution' => 'Shared practical HR feedback on onboarding documents (Next of Kin, licences, passports), contract renewals, disciplinary tracking, Email/WhatsApp payslip delivery, and NAPSA/NHIMA reconciliations.',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'name' => 'Taonga Peters',
                'role_title' => 'HR Consultant',
                'organization' => null,
                'category' => 'hr_finance',
                'contribution' => 'Provided consulting insights on employee self-service portal adoption, overtime coordination between HR and Finance, and automated expiry/milestone reminders.',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 11,
            ],
            [
                'name' => 'Jabulani Malambo',
                'role_title' => 'HR & Administration Officer',
                'organization' => 'Local Government',
                'category' => 'hr_finance',
                'contribution' => 'Highlighted the need for department leave-overlap visibility, digital loan consent tracking, structured record keeping, self-service profile updates, and work-permit/gratuity expiry alerts.',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 12,
            ],
            [
                'name' => 'Antony Ranjan',
                'role_title' => 'Managing Partner',
                'organization' => 'Chartered Accountants',
                'category' => 'tax_legal',
                'contribution' => 'Advised on executive cash-flow cost visibility, department/branch/project breakdowns, strict audit trails for staff and salary changes, and year-by-year statutory rule flexibility.',
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Hope Mwamba',
                'role_title' => 'Accountant',
                'organization' => 'Construction',
                'category' => 'tax_legal',
                'contribution' => 'Contributed accounting feedback on preserving leading zeros in direct CSV exports, portal-exact statutory submission formats, automatic loan repayment tracking, FNB bulk payouts, and payroll journal reconciliation.',
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 13,
            ],
        ];

        foreach ($contributors as $c) {
            if (! DB::table('contributors')->where('name', $c['name'])->exists()) {
                DB::table('contributors')->insert($c + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_records');

        Schema::table('employees', function (Blueprint $table) {
            foreach (['next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship'] as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
