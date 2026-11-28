<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maturity_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('maturity_domains', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('maturity_model_id')->constrained('maturity_models')->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('maturity_assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('maturity_model_id')->constrained('maturity_models')->cascadeOnDelete();
            $table->foreignUuid('maturity_domain_id')->constrained('maturity_domains')->cascadeOnDelete();
            $table->unsignedTinyInteger('current_level')->default(0);
            $table->unsignedTinyInteger('target_level')->default(3);
            $table->text('notes')->nullable();
            $table->foreignUuid('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('assessment_date')->nullable();
            $table->timestamps();
            $table->unique(['engagement_id', 'maturity_domain_id']);
        });

        Schema::create('report_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('output_formats')->default('pdf,docx,xlsx');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('report_template_id')->constrained('report_templates')->cascadeOnDelete();
            $table->string('reference')->index();
            $table->string('title');
            $table->string('format')->default('pdf');
            $table->string('classification')->default('confidential');
            $table->string('version')->default('1.0');
            $table->string('status')->default('draft')->index();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewer_name')->nullable();
            $table->date('issue_date')->nullable();
            $table->string('storage_path')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('report_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('report_id')->constrained('reports')->cascadeOnDelete();
            $table->json('payload');
            $table->string('checksum', 128)->nullable();
            $table->boolean('is_immutable')->default(false);
            $table->timestamps();
        });

        Schema::create('ai_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignUuid('engagement_id')->nullable()->constrained('engagements')->nullOnDelete();
            $table->string('job_type')->index();
            $table->string('status')->default('queued')->index();
            $table->json('input_payload')->nullable();
            $table->json('output_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ai_suggestions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ai_job_id')->nullable()->constrained('ai_jobs')->nullOnDelete();
            $table->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignUuid('engagement_id')->nullable()->constrained('engagements')->nullOnDelete();
            $table->string('suggestion_type')->index();
            $table->text('description');
            $table->json('source_references')->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->text('reasoning_summary')->nullable();
            $table->text('suggested_action')->nullable();
            $table->string('review_status')->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ai_review_decisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ai_suggestion_id')->constrained('ai_suggestions')->cascadeOnDelete();
            $table->string('decision');
            $table->text('notes')->nullable();
            $table->foreignUuid('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_review_decisions');
        Schema::dropIfExists('ai_suggestions');
        Schema::dropIfExists('ai_jobs');
        Schema::dropIfExists('report_snapshots');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('report_templates');
        Schema::dropIfExists('maturity_assessments');
        Schema::dropIfExists('maturity_domains');
        Schema::dropIfExists('maturity_models');
    }
};
