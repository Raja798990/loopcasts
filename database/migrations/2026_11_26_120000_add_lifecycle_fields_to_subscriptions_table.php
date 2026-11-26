<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The daily subscription check: reminder before the end, a person approves the removal,
 * a mail after the end. The timestamps make sure every mail is sent only once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            // New status "pending_removal": ended or renewal failed, waiting for a person to decide.
            $table->string('status', 20)->default('active')->change();
            $table->timestamp('reminder_sent_at')->nullable()->after('status');
            $table->timestamp('removal_requested_at')->nullable()->after('reminder_sent_at');
            $table->string('removal_reason', 20)->nullable()->after('removal_requested_at');
            $table->timestamp('ended_notice_sent_at')->nullable()->after('removal_reason');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['reminder_sent_at', 'removal_requested_at', 'removal_reason', 'ended_notice_sent_at']);
        });
    }
};
