<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('department_id')->nullable()->after('tenant_id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('department_id')->nullable()->after('tenant_id');
            $table->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
        });

        Schema::create('user_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('role');
            $table->string('token_hash', 64)->unique();
            $table->unsignedBigInteger('invited_by_id');
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'email']);
            $table->foreign(['tenant_id', 'department_id'])->references(['tenant_id', 'id'])->on('departments')->restrictOnDelete();
            $table->foreign(['tenant_id', 'invited_by_id'])->references(['tenant_id', 'id'])->on('users')->cascadeOnDelete();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['tenant_id', 'actor_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete();
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('user_invitations');
        Schema::table('categories', fn (Blueprint $table) => $table->dropConstrainedForeignId('department_id'));
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('phone');
        });
        Schema::dropIfExists('departments');
    }
};
