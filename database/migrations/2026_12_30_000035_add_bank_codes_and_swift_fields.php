<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('banks')) {
            Schema::table('banks', function (Blueprint $table) {
                if (! Schema::hasColumn('banks', 'bank_code')) {
                    $table->string('bank_code', 20)->nullable();
                }
                if (! Schema::hasColumn('banks', 'swift_code')) {
                    $table->string('swift_code', 20)->nullable();
                }
                if (! Schema::hasColumn('banks', 'default_sort_code')) {
                    $table->string('default_sort_code', 20)->nullable();
                }
                if (! Schema::hasColumn('banks', 'notes')) {
                    $table->string('notes', 255)->nullable();
                }
            });
        }

        if (Schema::hasTable('bank_branches') && ! Schema::hasColumn('bank_branches', 'sort_code')) {
            Schema::table('bank_branches', function (Blueprint $table) {
                $table->string('sort_code', 20)->nullable();
            });
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (! Schema::hasColumn('employees', 'bank_code')) {
                    $table->string('bank_code', 20)->nullable();
                }
                if (! Schema::hasColumn('employees', 'bank_swift_code')) {
                    $table->string('bank_swift_code', 20)->nullable();
                }
            });
        }

        if (Schema::hasTable('contractors')) {
            Schema::table('contractors', function (Blueprint $table) {
                if (! Schema::hasColumn('contractors', 'bank_code')) {
                    $table->string('bank_code', 20)->nullable();
                }
                if (! Schema::hasColumn('contractors', 'bank_swift_code')) {
                    $table->string('bank_swift_code', 20)->nullable();
                }
                if (! Schema::hasColumn('contractors', 'bank_sort_code')) {
                    $table->string('bank_sort_code', 20)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['employees', 'bank_detail_changes'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'bank_code')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['bank_code', 'bank_swift_code']);
                });
            }
        }

        if (Schema::hasTable('contractors') && Schema::hasColumn('contractors', 'bank_sort_code')) {
            Schema::table('contractors', function (Blueprint $table) {
                $table->dropColumn(['bank_code', 'bank_swift_code', 'bank_sort_code']);
            });
        }

        if (Schema::hasTable('bank_branches') && Schema::hasColumn('bank_branches', 'sort_code')) {
            Schema::table('bank_branches', function (Blueprint $table) {
                $table->dropColumn('sort_code');
            });
        }

        if (Schema::hasTable('banks') && Schema::hasColumn('banks', 'bank_code')) {
            Schema::table('banks', function (Blueprint $table) {
                $table->dropColumn(['bank_code', 'swift_code', 'default_sort_code', 'notes']);
            });
        }
    }
};
