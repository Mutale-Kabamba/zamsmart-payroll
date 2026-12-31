<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contributors')) {
            Schema::create('contributors', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('role_title', 150);
                $table->string('organization', 150)->nullable();
                $table->string('category', 40)->default('hr_finance');
                $table->text('contribution')->nullable();
                $table->string('avatar_path', 255)->nullable();
                $table->string('website_url', 255)->nullable();
                $table->string('linkedin_url', 255)->nullable();
                $table->string('github_url', 255)->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // Pre-seed Waza Kamanga (Gemarcade / GemarPay) as the first featured contributor.
        if (! DB::table('contributors')->where('name', 'Waza Kamanga')->exists()) {
            DB::table('contributors')->insert([
                'name' => 'Waza Kamanga',
                'role_title' => 'HR, Finance & Management',
                'organization' => 'Gemarcade / GemarPay',
                'category' => 'hr_finance',
                'contribution' => 'Authored and handed over the GemarPay v1.6.4 payroll specification — shaping ZamSmart\'s accounting journals, Chart of Accounts mapping, month-end gratuity & leave liability schedules, portal-exact statutory CSV layouts, and Employment Code Act leave rules.',
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contributors');
    }
};
