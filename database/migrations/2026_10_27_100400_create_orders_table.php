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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('product_id')->constrained();
            // Only filled for a single-course order.
            $table->foreignId('course_id')->nullable()->constrained();
            // Invoice number from the old spreadsheets. Not unique: the source has duplicates.
            $table->string('legacy_invoice_nr', 20)->nullable()->index();
            $table->char('country', 2);
            $table->string('vat_number', 20)->nullable();
            $table->unsignedTinyInteger('vat_rate'); // percent, e.g. 21
            $table->unsignedInteger('price_excl_cents');
            $table->unsignedInteger('vat_cents');
            $table->unsignedInteger('total_cents');
            $table->enum('status', ['pending', 'paid', 'failed', 'cancelled'])->default('pending');
            $table->date('ordered_on');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
