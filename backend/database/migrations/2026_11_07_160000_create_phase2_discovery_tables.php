<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_processes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->nullable()->constrained('engagements')->nullOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->string('criticality')->default('medium')->index();
            $table->string('owner_name')->nullable();
            $table->text('dependencies')->nullable();
            $table->text('continuity_requirements')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'name']);
        });

        Schema::create('client_stakeholders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('name');
            $table->string('role')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone')->nullable();
            $table->string('organization')->nullable();
            $table->string('department')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('discovery_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('section');
            $table->string('title');
            $table->text('content')->nullable();
            $table->unsignedTinyInteger('completion_percent')->default(0);
            $table->string('status')->default('in_progress')->index();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'section']);
        });

        Schema::create('questionnaires', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->index();
            $table->text('description')->nullable();
            $table->boolean('is_template')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('questionnaire_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('questionnaire_id')->constrained('questionnaires')->cascadeOnDelete();
            $table->string('version')->default('1.0');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['questionnaire_id', 'version']);
        });

        Schema::create('question_sections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('questionnaire_version_id')->constrained('questionnaire_versions')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('question_section_id')->constrained('question_sections')->cascadeOnDelete();
            $table->string('code')->nullable();
            $table->text('prompt');
            $table->string('answer_type')->default('yes_no_partial');
            $table->boolean('is_mandatory')->default(true);
            $table->decimal('weight', 8, 2)->default(1);
            $table->boolean('risk_relevant')->default(false);
            $table->string('framework_reference')->nullable();
            $table->json('conditions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('label');
            $table->string('value');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('questionnaire_version_id')->nullable()->constrained('questionnaire_versions')->nullOnDelete();
            $table->string('title');
            $table->string('assessment_type')->index();
            $table->string('status')->default('not_started')->index();
            $table->foreignUuid('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['engagement_id', 'status']);
        });

        Schema::create('responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignUuid('question_id')->constrained('questions')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('answer_status')->default('not_assessed')->index();
            $table->text('answer_value')->nullable();
            $table->text('explanation')->nullable();
            $table->string('interview_source')->nullable();
            $table->date('assessment_date')->nullable();
            $table->foreignUuid('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('confidence_level')->nullable();
            $table->string('validation_status')->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['assessment_id', 'question_id']);
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('title');
            $table->string('interviewee_name')->nullable();
            $table->string('interviewee_role')->nullable();
            $table->string('department')->nullable();
            $table->timestamp('interviewed_at')->nullable();
            $table->string('mode')->default('on_site');
            $table->foreignUuid('interviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('scheduled')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('interview_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('interview_id')->constrained('interviews')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->text('content');
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_notes');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('responses');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_sections');
        Schema::dropIfExists('questionnaire_versions');
        Schema::dropIfExists('questionnaires');
        Schema::dropIfExists('discovery_records');
        Schema::dropIfExists('client_stakeholders');
        Schema::dropIfExists('business_processes');
    }
};
