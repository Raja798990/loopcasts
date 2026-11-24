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
        Schema::table('orders', function (Blueprint $table) {
            // NULL = VAT not known yet (imported orders). 0 is a real rate (reverse charge).
            $table->unsignedTinyInteger('vat_rate')->nullable()->change();
            $table->unsignedInteger('vat_cents')->nullable()->change();
            $table->unsignedInteger('total_cents')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('vat_rate')->nullable(false)->change();
            $table->unsignedInteger('vat_cents')->nullable(false)->change();
            $table->unsignedInteger('total_cents')->nullable(false)->change();
        });
    }
};
