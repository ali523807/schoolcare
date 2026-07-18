<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->boolean('is_safeguarding')->default(false)->index()->after('is_confidential');
            $table->string('safeguarding_severity', 30)->nullable()->after('is_safeguarding');
            $table->unsignedBigInteger('implicated_user_id')->nullable()->after('assignee_id');
            $table->foreign(['tenant_id', 'implicated_user_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete();
        });

        Schema::create('ticket_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 40)->default('reviewer');
            $table->unsignedBigInteger('added_by_id')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'ticket_id', 'user_id']);
            $table->foreign(['tenant_id', 'ticket_id'])->references(['tenant_id', 'id'])->on('tickets')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'user_id'])->references(['tenant_id', 'id'])->on('users')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'added_by_id'])->references(['tenant_id', 'id'])->on('users')->restrictOnDelete();
        });

        Schema::table('ticket_comments', function (Blueprint $table): void {
            $table->string('visibility', 30)->default('public')->index()->after('is_internal');
        });
        DB::table('ticket_comments')->where('is_internal', true)->update(['visibility' => 'internal']);
    }

    public function down(): void
    {
        Schema::table('ticket_comments', fn (Blueprint $table) => $table->dropColumn('visibility'));
        Schema::dropIfExists('ticket_participants');
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id', 'implicated_user_id']);
            $table->dropColumn(['is_safeguarding', 'safeguarding_severity', 'implicated_user_id']);
        });
    }
};
