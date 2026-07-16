<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('plan')->default('starter')->after('status');
            $table->string('subscription_status')->default('trialing')->after('plan');
            $table->timestamp('trial_ends_at')->nullable()->after('subscription_status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('staff')->after('email');
            $table->string('status')->default('active')->after('role');
        });

        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            $table->dropPrimary(['email']);
            $table->foreignId('tenant_id')->first()->constrained()->cascadeOnDelete();
            $table->primary(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            $table->dropPrimary(['tenant_id', 'email']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->primary('email');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'status']);
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['plan', 'subscription_status', 'trial_ends_at']);
        });
    }
};
