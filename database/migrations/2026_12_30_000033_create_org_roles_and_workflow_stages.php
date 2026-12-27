<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('org_roles')) {
            Schema::create('org_roles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('slug', 80);
                $table->string('description', 255)->nullable();
                $table->json('permissions');
                $table->boolean('is_system')->default(false);
                $table->timestamps();

                $table->unique(['company_profile_id', 'slug']);
            });
        }

        if (Schema::hasTable('company_user') && ! Schema::hasColumn('company_user', 'org_role_id')) {
            Schema::table('company_user', function (Blueprint $table) {
                $table->foreignId('org_role_id')->nullable()->after('role')
                    ->constrained('org_roles')->nullOnDelete();
            });
        }

        if (Schema::hasTable('approval_policies') && ! Schema::hasColumn('approval_policies', 'initiator_roles')) {
            Schema::table('approval_policies', function (Blueprint $table) {
                $table->json('initiator_roles')->nullable()->after('block_self_approval');
                $table->json('preparer_roles')->nullable()->after('initiator_roles');
                $table->json('checker_roles')->nullable()->after('preparer_roles');
                $table->json('approver_roles')->nullable()->after('checker_roles');
                $table->boolean('require_checker')->default(false)->after('approver_roles');
            });
        }

        if (Schema::hasTable('approval_policy_steps') && ! Schema::hasColumn('approval_policy_steps', 'stage')) {
            Schema::table('approval_policy_steps', function (Blueprint $table) {
                $table->string('stage', 20)->default('approve')->after('label');
                $table->boolean('is_optional')->default(false)->after('stage');
                $table->foreignId('org_role_id')->nullable()->after('approver_type')
                    ->constrained('org_roles')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('approval_policy_steps') && Schema::hasColumn('approval_policy_steps', 'stage')) {
            Schema::table('approval_policy_steps', function (Blueprint $table) {
                $table->dropConstrainedForeignId('org_role_id');
                $table->dropColumn(['stage', 'is_optional']);
            });
        }

        if (Schema::hasTable('approval_policies') && Schema::hasColumn('approval_policies', 'initiator_roles')) {
            Schema::table('approval_policies', function (Blueprint $table) {
                $table->dropColumn(['initiator_roles', 'preparer_roles', 'checker_roles', 'approver_roles', 'require_checker']);
            });
        }

        if (Schema::hasTable('company_user') && Schema::hasColumn('company_user', 'org_role_id')) {
            Schema::table('company_user', function (Blueprint $table) {
                $table->dropConstrainedForeignId('org_role_id');
            });
        }

        Schema::dropIfExists('org_roles');
    }
};
