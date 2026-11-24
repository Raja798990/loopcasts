<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orders now also come from the website: they get a payment id (Mollie), the moment they were
     * paid and the VAT rule that was applied. Invoice numbers are no longer typed by hand, so the
     * column loses its "legacy" name. A counter per year hands out numbers without gaps or doubles.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('legacy_invoice_nr', 'invoice_nr');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('vat_rule', 20)->nullable()->after('vat_rate');
            $table->string('payment_id', 64)->nullable()->unique()->after('status');
            $table->timestamp('paid_at')->nullable()->after('payment_id');
        });

        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_counters');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['payment_id']);
            $table->dropColumn(['vat_rule', 'payment_id', 'paid_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('invoice_nr', 'legacy_invoice_nr');
        });
    }
};
