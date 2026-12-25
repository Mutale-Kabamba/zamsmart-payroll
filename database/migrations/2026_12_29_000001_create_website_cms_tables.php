<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Super Admin CMS for the public website: editable content, FAQs, enquiries inbox and an activity log. */
return new class extends Migration
{
    public function up(): void
    {
        // Saved overrides of the defaults in config/cms.php (pages, legal documents, site settings).
        Schema::create('cms_entries', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 300);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 150)->index();
            $table->string('phone', 40)->nullable();
            $table->string('company', 150)->nullable();
            $table->string('topic', 80)->index();
            $table->text('message');
            $table->string('status', 20)->default('new')->index(); // new | open | replied | closed
            $table->text('notes')->nullable(); // internal, never shown to the sender
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiry_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 200);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area', 40)->index(); // pages, legal, settings, faqs, publications, inquiries, employers
            $table->string('description', 300);
            $table->string('url', 300)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // The FAQs that were written into the How it Works page.
        $faqs = [
            ['Can I change a payroll run after it\'s approved?', 'No. Approval locks the run and freezes each payslip, so what employees received always matches your records. Make corrections in the next run, for example with an arrears or back pay component.'],
            ['What happens when tax rates change?', 'Add a new statutory rule version with its effective date. New runs use the version in force on their pay date, and older runs keep the rates they were calculated with.'],
            ['What counts as a blocker?', 'Zero or negative net pay, basic pay below the minimum wage for the employee\'s category, and two employees sharing a bank or mobile-money account. These must be resolved before approval.'],
            ['Do employees need an account to get their payslip?', 'No. WhatsApp links work without logging in and expire after 14 days. Employees with a portal account can also download all their payslips and P9 forms.'],
            ['Who can see what?', 'HR / Admin users manage employees, payroll, leave and settings. Employees only see their own payslips, leave and documents in the self-service portal.'],
        ];
        foreach ($faqs as $i => [$question, $answer]) {
            DB::table('faqs')->insert([
                'question' => $question, 'answer' => $answer, 'sort_order' => $i + 1,
                'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('inquiry_replies');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('cms_entries');
    }
};
