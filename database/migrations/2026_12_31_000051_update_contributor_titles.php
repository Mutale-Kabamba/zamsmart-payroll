<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('contributors')
            ->where('name', 'Antony Ranjan')
            ->update([
                'role_title' => 'Managing Partner',
                'organization' => 'PKF Zambia',
                'updated_at' => now(),
            ]);

        DB::table('contributors')
            ->where('name', 'Taonga Peters')
            ->update([
                'role_title' => 'Founder',
                'organization' => 'Nkwachi HR Consultancy',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('contributors')
            ->where('name', 'Antony Ranjan')
            ->update([
                'role_title' => 'Managing Partner',
                'organization' => 'Chartered Accountants',
                'updated_at' => now(),
            ]);

        DB::table('contributors')
            ->where('name', 'Taonga Peters')
            ->update([
                'role_title' => 'HR Consultant',
                'organization' => null,
                'updated_at' => now(),
            ]);
    }
};
