<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Replaces "newsletter list MASTER.xlsx": one row per address, who confirmed and who left, and why. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('first_name', 100)->nullable();
            $table->string('source', 20);                    // form, import
            $table->timestamp('subscribed_at')->nullable();  // asked to join (or "added" date in the old list)
            $table->timestamp('confirmed_at')->nullable();   // clicked the confirmation link (double opt-in)
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('unsubscribe_reason', 30)->nullable(); // link, reply, staff
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
