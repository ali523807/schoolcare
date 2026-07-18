<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false)->index();
            $table->timestamps();
            $table->unique(['tenant_id', 'name']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('school_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name', 60);
            $table->string('section', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'academic_year_id', 'name', 'section']);
            $table->foreign(['tenant_id', 'academic_year_id'])->references(['tenant_id', 'id'])->on('academic_years')->restrictOnDelete();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('school_class_id')->nullable();
            $table->string('admission_number', 80);
            $table->string('name', 150);
            $table->date('date_of_birth')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->unique(['tenant_id', 'admission_number']);
            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'school_class_id'])->references(['tenant_id', 'id'])->on('school_classes')->restrictOnDelete();
        });

        Schema::create('guardian_student', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('guardian_id');
            $table->unsignedBigInteger('student_id');
            $table->string('relationship', 40);
            $table->boolean('is_primary')->default(false);
            $table->boolean('can_submit_tickets')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'guardian_id', 'student_id']);
            $table->foreign(['tenant_id', 'guardian_id'])->references(['tenant_id', 'id'])->on('users')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'student_id'])->references(['tenant_id', 'id'])->on('students')->cascadeOnDelete();
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->unsignedBigInteger('student_id')->nullable()->after('requester_id');
            $table->foreign(['tenant_id', 'student_id'])->references(['tenant_id', 'id'])->on('students')->restrictOnDelete();
            $table->index(['tenant_id', 'student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id', 'student_id']);
            $table->dropIndex(['tenant_id', 'student_id', 'created_at']);
            $table->dropColumn('student_id');
        });
        Schema::dropIfExists('guardian_student');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('academic_years');
    }
};
