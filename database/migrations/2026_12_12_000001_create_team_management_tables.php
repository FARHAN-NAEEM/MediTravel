<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_designations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn');
            $table->string('section')->default('team');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_bn');
            $table->foreignId('team_designation_id')->constrained()->restrictOnDelete();
            $table->string('founder_title')->nullable();
            $table->string('founder_title_bn')->nullable();
            $table->string('photo')->nullable();
            $table->text('summary')->nullable();
            $table->text('summary_bn')->nullable();
            $table->text('biography')->nullable();
            $table->text('biography_bn')->nullable();
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('team_member_designation', function (Blueprint $table) {
            $table->foreignId('team_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_designation_id')->constrained()->restrictOnDelete();
            $table->primary(['team_member_id', 'team_designation_id']);
        });
        Schema::create('team_about_settings', function (Blueprint $table) {
            $table->id();
            $table->text('intro');
            $table->text('intro_bn');
            $table->text('mission')->nullable();
            $table->text('mission_bn')->nullable();
            $table->text('vision')->nullable();
            $table->text('vision_bn')->nullable();
            $table->timestamps();
        });
        Schema::create('team_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('team_member_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->string('locale', 2)->default('en');
            $table->string('status')->default('draft');
            $table->date('expires_at')->nullable();
            $table->string('recipient')->nullable();
            $table->string('purpose')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->text('statement')->nullable();
            $table->string('signatory');
            $table->string('signatory_designation');
            $table->string('signature_path')->nullable();
            $table->string('seal_path')->nullable();
            $table->json('snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_documents');
        Schema::dropIfExists('team_about_settings');
        Schema::dropIfExists('team_member_designation');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('team_designations');
    }
};
