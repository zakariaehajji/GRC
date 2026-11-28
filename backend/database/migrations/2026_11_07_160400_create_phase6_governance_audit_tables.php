<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->nullable()->constrained('engagements')->nullOnDelete();
            $table->string('title');
            $table->string('reference')->nullable()->index();
            $table->string('category')->index();
            $table->string('owner_name')->nullable();
            $table->string('approval_authority')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('review_date')->nullable();
            $table->string('status')->default('draft')->index();
            $table->json('associated_frameworks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('policy_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->string('version')->default('0.1');
            $table->longText('content')->nullable();
            $table->string('status')->default('draft')->index();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('approvable');
            $table->string('approver_name');
            $table->string('decision')->default('pending')->index();
            $table->text('comments')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('reference')->nullable()->index();
            $table->string('title');
            $table->text('objectives')->nullable();
            $table->text('scope')->nullable();
            $table->text('criteria')->nullable();
            $table->string('status')->default('planned')->index();
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->foreignUuid('lead_auditor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('audit_programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('audit_id')->constrained('audits')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->string('status')->default('planned')->index();
            $table->timestamps();
        });

        Schema::create('audit_checklists', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('audit_id')->constrained('audits')->cascadeOnDelete();
            $table->string('item');
            $table->string('result')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('findings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('audit_id')->nullable()->constrained('audits')->nullOnDelete();
            $table->string('reference')->index();
            $table->string('title');
            $table->string('finding_type')->default('observation')->index();
            $table->text('description')->nullable();
            $table->text('criteria')->nullable();
            $table->text('condition')->nullable();
            $table->text('cause')->nullable();
            $table->text('consequence')->nullable();
            $table->foreignUuid('risk_id')->nullable()->constrained('risks')->nullOnDelete();
            $table->string('severity')->default('medium')->index();
            $table->text('recommendation')->nullable();
            $table->string('responsible_department')->nullable();
            $table->string('status')->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'reference']);
        });

        Schema::create('actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('finding_id')->nullable()->constrained('findings')->nullOnDelete();
            $table->string('reference')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('responsible_person')->nullable();
            $table->string('department')->nullable();
            $table->string('priority')->default('medium')->index();
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable()->index();
            $table->decimal('estimated_budget', 12, 2)->nullable();
            $table->string('status')->default('open')->index();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->string('validation_result')->nullable();
            $table->text('completion_evidence')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'reference']);
        });

        Schema::create('action_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('action_id')->constrained('actions')->cascadeOnDelete();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->text('note')->nullable();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('action_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('action_id')->constrained('actions')->cascadeOnDelete();
            $table->text('comment');
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('action_validations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('action_id')->constrained('actions')->cascadeOnDelete();
            $table->string('result');
            $table->text('notes')->nullable();
            $table->foreignUuid('validator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_validations');
        Schema::dropIfExists('action_comments');
        Schema::dropIfExists('action_updates');
        Schema::dropIfExists('actions');
        Schema::dropIfExists('findings');
        Schema::dropIfExists('audit_checklists');
        Schema::dropIfExists('audit_programs');
        Schema::dropIfExists('audits');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('policy_versions');
        Schema::dropIfExists('policies');
    }
};
