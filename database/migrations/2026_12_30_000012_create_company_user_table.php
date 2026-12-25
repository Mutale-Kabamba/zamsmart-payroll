<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Back-office users (admin, HR / Accountant) can belong to several employers.
 * users.company_profile_id + users.role remain the *active* company and role;
 * company_user lists every employer the user may switch to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('role'); // admin | hr
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'company_profile_id']);
            $table->index(['company_profile_id', 'role']);
        });

        $now = now();
        DB::table('users')->whereIn('role', ['admin', 'hr'])->whereNotNull('company_profile_id')
            ->orderBy('id')->each(function ($user) use ($now) {
                DB::table('company_user')->insert([
                    'user_id' => $user->id,
                    'company_profile_id' => $user->company_profile_id,
                    'role' => $user->role,
                    'deactivated_at' => $user->deactivated_at,
                    'invited_by' => $user->invited_by,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_user');
    }
};
