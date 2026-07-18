<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('mfa_secret')->nullable();
            $table->text('mfa_recovery_codes')->nullable();
            $table->timestamp('mfa_confirmed_at')->nullable();
        });
        Schema::table('ticket_attachments', function (Blueprint $table): void {
            $table->string('scan_status', 30)->default('pending')->index();
            $table->timestamp('scanned_at')->nullable();
            $table->string('scan_message', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_attachments', fn (Blueprint $table) => $table->dropColumn(['scan_status', 'scanned_at', 'scan_message']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['mfa_secret', 'mfa_recovery_codes', 'mfa_confirmed_at']));
    }
};
