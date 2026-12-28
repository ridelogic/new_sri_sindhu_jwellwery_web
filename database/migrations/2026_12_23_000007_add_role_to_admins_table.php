<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'admins' has no creating migration (built directly in the live DB
     * before migrations were adopted here) — it may not exist yet when
     * this runs against a fresh test database, where the legacy-tables
     * test trait creates it afterward with 'role' already included.
     */
    public function up(): void
    {
        if (!Schema::hasTable('admins') || Schema::hasColumn('admins', 'role')) {
            return;
        }

        Schema::table('admins', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('status');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'role')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
