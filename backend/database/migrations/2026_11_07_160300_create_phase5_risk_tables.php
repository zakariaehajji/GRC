<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('threats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vulnerabilities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('risks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('reference')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('business_process')->nullable();
            $table->foreignUuid('threat_id')->nullable()->constrained('threats')->nullOnDelete();
            $table->foreignUuid('vulnerability_id')->nullable()->constrained('vulnerabilities')->nullOnDelete();
            $table->text('consequences')->nullable();
            $table->text('existing_controls')->nullable();
            $table->unsignedTinyInteger('likelihood')->default(1);
            $table->unsignedTinyInteger('impact')->default(1);
            $table->unsignedSmallInteger('inherent_score')->default(1)->index();
            $table->string('risk_owner')->nullable();
            $table->string('risk_category')->nullable()->index();
            $table->string('treatment_strategy')->nullable()->index();
            $table->text('treatment_actions')->nullable();
            $table->unsignedTinyInteger('residual_likelihood')->nullable();
            $table->unsignedTinyInteger('residual_impact')->nullable();
            $table->unsignedSmallInteger('residual_score')->nullable()->index();
            $table->string('acceptance_status')->default('pending')->index();
            $table->string('status')->default('open')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'reference']);
        });

        Schema::create('risk_assets', function (Blueprint $table) {
            $table->foreignUuid('risk_id')->constrained('risks')->cascadeOnDelete();
            $table->foreignUuid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->primary(['risk_id', 'asset_id']);
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('risk_id')->constrained('risks')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->unsignedTinyInteger('likelihood');
            $table->unsignedTinyInteger('impact');
            $table->unsignedSmallInteger('score');
            $table->string('score_type')->default('inherent');
            $table->text('notes')->nullable();
            $table->foreignUuid('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('risk_treatments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('risk_id')->constrained('risks')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('strategy');
            $table->text('plan')->nullable();
            $table->string('owner')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status')->default('planned')->index();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('risk_acceptances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('risk_id')->constrained('risks')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('accepted_by_name')->nullable();
            $table->date('accepted_on')->nullable();
            $table->text('rationale')->nullable();
            $table->date('review_date')->nullable();
            $table->string('status')->default('proposed')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('engagement_risk_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete()->unique();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->unsignedTinyInteger('low_max')->default(4);
            $table->unsignedTinyInteger('moderate_max')->default(9);
            $table->unsignedTinyInteger('high_max')->default(16);
            $table->json('likelihood_labels')->nullable();
            $table->json('impact_labels')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_risk_settings');
        Schema::dropIfExists('risk_acceptances');
        Schema::dropIfExists('risk_treatments');
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('risk_assets');
        Schema::dropIfExists('risks');
        Schema::dropIfExists('vulnerabilities');
        Schema::dropIfExists('threats');
    }
};
