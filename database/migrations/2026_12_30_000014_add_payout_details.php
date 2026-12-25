<?php

use App\Support\PaymentDetails;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('bank_sort_code', 20)->nullable()->after('bank_branch');
        });
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('payout_bank_layout', 30)->nullable();
        });

        // Tidy existing mobile money details: 0XXXXXXXXX numbers and the provider read from the prefix.
        DB::table('employees')->where('payment_method', 'mobile_money')->orderBy('id')->each(function ($e) {
            $clean = PaymentDetails::normalize(['payment_method' => 'mobile_money', 'bank_name' => $e->bank_name, 'bank_account_no' => $e->bank_account_no]);
            DB::table('employees')->where('id', $e->id)->update([
                'bank_name' => $clean['bank_name'] ?? $e->bank_name,
                'bank_account_no' => $clean['bank_account_no'] ?? $e->bank_account_no,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('bank_sort_code'));
        Schema::table('company_profiles', fn (Blueprint $t) => $t->dropColumn('payout_bank_layout'));
    }
};
