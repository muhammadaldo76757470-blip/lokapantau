<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citizen_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('public_project_id')->nullable()->constrained('public_projects')->nullOnDelete();
            $table->foreignId('assigned_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 80);
            $table->enum('priority', ['normal', 'tinggi', 'kritikal'])->default('normal');
            $table->string('location');
            $table->text('description');
            $table->string('evidence_image')->nullable();
            $table->string('resolution_image')->nullable();
            $table->text('resolution_note')->nullable();
            $table->text('citizen_feedback')->nullable();
            $table->unsignedTinyInteger('citizen_rating')->nullable();
            $table->enum('status', ['menunggu_verifikasi', 'diproses', 'menunggu_konfirmasi_warga', 'selesai', 'revisi'])->default('menunggu_verifikasi');
            $table->unsignedInteger('sla_hours')->default(168);
            $table->timestamp('sla_deadline')->useCurrent();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('upvotes_count')->default(0);
            $table->boolean('is_anonymous')->default(false);
            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index('sla_deadline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citizen_reports');
    }
};
