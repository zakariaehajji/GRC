<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->string('category')->index();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('reference')->nullable()->index();
            $table->string('name');
            $table->string('category')->index();
            $table->foreignUuid('asset_type_id')->nullable()->constrained('asset_types')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('model')->nullable();
            $table->string('operating_system')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('location')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('department')->nullable();
            $table->string('criticality')->default('medium')->index();
            $table->unsignedTinyInteger('confidentiality')->default(1);
            $table->unsignedTinyInteger('integrity')->default(1);
            $table->unsignedTinyInteger('availability')->default(1);
            $table->string('data_classification')->nullable();
            $table->string('lifecycle_status')->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['engagement_id', 'category']);
        });

        Schema::create('asset_dependencies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignUuid('depends_on_asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('dependency_type')->default('depends_on');
            $table->timestamps();
            $table->unique(['asset_id', 'depends_on_asset_id']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->nullable()->constrained('engagements')->nullOnDelete();
            $table->string('reference')->nullable()->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('source')->nullable();
            $table->string('collection_method')->nullable();
            $table->date('collection_date')->nullable();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('confidentiality_level')->default('confidential')->index();
            $table->string('review_status')->default('pending')->index();
            $table->date('review_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('document_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->unsignedInteger('version_number')->default(1);
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_filename');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('file_hash', 128)->nullable()->index();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['document_id', 'version_number']);
        });

        Schema::create('evidence', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('status')->default('collected')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('evidence_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('evidence_id')->constrained('evidence')->cascadeOnDelete();
            $table->uuidMorphs('linkable');
            $table->string('link_role')->nullable();
            $table->timestamps();
            $table->unique(['evidence_id', 'linkable_type', 'linkable_id'], 'evidence_links_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidence_links');
        Schema::dropIfExists('evidence');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('asset_dependencies');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_types');
    }
};
