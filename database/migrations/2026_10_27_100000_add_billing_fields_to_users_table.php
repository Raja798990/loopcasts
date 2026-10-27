<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The old members export has no names and only MD5 hashes.
            $table->string('name')->nullable()->change();
            $table->string('password')->nullable()->change();

            $table->string('company')->nullable()->after('email');
            $table->string('vat_number', 20)->nullable()->after('company');
            $table->char('country', 2)->nullable()->after('vat_number');
            // Old MD5 hash, replaced by a bcrypt password on first login.
            $table->char('legacy_md5', 32)->nullable()->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['company', 'vat_number', 'country', 'legacy_md5']);
        });
    }
};
