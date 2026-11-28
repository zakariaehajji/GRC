<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frameworks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('publisher')->nullable();
            $table->boolean('is_licensed_content')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('framework_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('framework_id')->constrained('frameworks')->cascadeOnDelete();
            $table->string('version');
            $table->date('published_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['framework_id', 'version']);
        });

        Schema::create('framework_domains', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('framework_version_id')->constrained('framework_versions')->cascadeOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('controls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('framework_version_id')->constrained('framework_versions')->cascadeOnDelete();
            $table->foreignUuid('framework_domain_id')->nullable()->constrained('framework_domains')->nullOnDelete();
            // Defer self-FK: Postgres needs the PK unique constraint committed before referencing it.
            $table->uuid('parent_control_id')->nullable();
            $table->string('reference');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('control_type')->nullable();
            $table->text('applicability_criteria')->nullable();
            $table->text('assessment_guidance')->nullable();
            $table->string('source_reference')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['framework_version_id', 'reference']);
        });

        Schema::table('controls', function (Blueprint $table) {
            $table->foreign('parent_control_id')
                ->references('id')
                ->on('controls')
                ->nullOnDelete();
        });

        Schema::create('control_mappings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('source_control_id')->constrained('controls')->cascadeOnDelete();
            $table->foreignUuid('target_control_id')->constrained('controls')->cascadeOnDelete();
            $table->string('mapping_type')->default('related');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['source_control_id', 'target_control_id']);
        });

        Schema::create('applicability_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('control_id')->constrained('controls')->cascadeOnDelete();
            $table->boolean('is_applicable')->default(true);
            $table->text('justification')->nullable();
            $table->timestamps();
            $table->unique(['engagement_id', 'control_id']);
        });

        Schema::create('control_assessments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('control_id')->constrained('controls')->cascadeOnDelete();
            $table->boolean('is_applicable')->default(true);
            $table->string('implementation_status')->default('not_assessed')->index();
            $table->unsignedTinyInteger('implementation_percentage')->default(0);
            $table->text('assessment_notes')->nullable();
            $table->text('gap_description')->nullable();
            $table->foreignUuid('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('assessment_date')->nullable();
            $table->string('validation_status')->default('pending')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'control_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_assessments');
        Schema::dropIfExists('applicability_records');
        Schema::dropIfExists('control_mappings');
        Schema::dropIfExists('controls');
        Schema::dropIfExists('framework_domains');
        Schema::dropIfExists('framework_versions');
        Schema::dropIfExists('frameworks');
    }
};
