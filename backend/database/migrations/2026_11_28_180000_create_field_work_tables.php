<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_playbook_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->unsignedSmallInteger('day_number')->index();
            $table->string('field_role')->index();
            $table->string('title');
            $table->string('module_target')->nullable();
            $table->text('objective');
            $table->text('method');
            $table->json('checklist')->nullable();
            $table->json('expected_proofs')->nullable();
            $table->json('system_inputs')->nullable();
            $table->unsignedTinyInteger('estimated_minutes')->default(60);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('engagement_field_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('field_role')->index();
            $table->string('display_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['engagement_id', 'user_id']);
            $table->unique(['engagement_id', 'field_role']);
        });

        Schema::create('engagement_field_states', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete()->unique();
            $table->unsignedSmallInteger('current_day')->default(1);
            $table->date('day_started_on')->nullable();
            $table->string('status')->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('field_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('playbook_task_id')->nullable()->constrained('field_playbook_tasks')->nullOnDelete();
            $table->foreignUuid('assigned_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('field_role')->index();
            $table->unsignedSmallInteger('day_number')->index();
            $table->string('code')->index();
            $table->string('title');
            $table->string('module_target')->nullable();
            $table->text('objective');
            $table->text('method');
            $table->json('checklist')->nullable();
            $table->json('expected_proofs')->nullable();
            $table->json('system_inputs')->nullable();
            $table->unsignedTinyInteger('estimated_minutes')->default(60);
            $table->string('status')->default('todo')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->json('checklist_progress')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['engagement_id', 'code', 'day_number', 'assigned_user_id'], 'field_tasks_unique_assign');
            $table->index(['engagement_id', 'day_number', 'field_role']);
        });

        Schema::create('field_task_proofs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('field_task_id')->constrained('field_tasks')->cascadeOnDelete();
            $table->foreignUuid('engagement_id')->constrained('engagements')->cascadeOnDelete();
            $table->foreignUuid('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('evidence_id')->nullable()->constrained('evidence')->nullOnDelete();
            $table->string('label')->nullable();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_filename');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('file_hash')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_task_proofs');
        Schema::dropIfExists('field_tasks');
        Schema::dropIfExists('engagement_field_states');
        Schema::dropIfExists('engagement_field_members');
        Schema::dropIfExists('field_playbook_tasks');
    }
};
