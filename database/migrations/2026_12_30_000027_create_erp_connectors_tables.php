<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('erp_connectors')) {
            Schema::create('erp_connectors', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('provider', 40); // sage_pastel | quickbooks | xero | tally | webhook | generic
                $table->string('mode', 20)->default('file'); // file | webhook
                $table->text('webhook_url')->nullable();
                $table->text('webhook_secret')->nullable(); // encrypted at rest
                $table->boolean('split_by_department')->default(false);
                $table->boolean('is_active')->default(true);
                $table->json('account_mappings')->nullable(); // key => ['code' => '...', 'name' => '...', 'type' => 'debit|credit']
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('erp_journal_logs')) {
            Schema::create('erp_journal_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('erp_connector_id')->constrained('erp_connectors')->cascadeOnDelete();
                $table->string('action', 30); // export | webhook_test
                $table->string('format', 30); // csv | xml | json | webhook
                $table->string('status', 20); // success | failed
                $table->decimal('total_debits', 14, 2)->default(0);
                $table->decimal('total_credits', 14, 2)->default(0);
                $table->integer('response_code')->nullable();
                $table->text('response_message')->nullable();
                $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_journal_logs');
        Schema::dropIfExists('erp_connectors');
    }
};
