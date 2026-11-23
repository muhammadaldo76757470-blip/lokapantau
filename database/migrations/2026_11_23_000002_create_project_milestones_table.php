<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('public_project_id')->constrained('public_projects')->cascadeOnDelete();
            $table->unsignedTinyInteger('stage_number');
            $table->string('title');
            $table->unsignedTinyInteger('target_percentage');
            $table->unsignedTinyInteger('actual_percentage')->default(0);
            $table->unsignedBigInteger('budget_used')->default(0);
            $table->enum('status', ['terjadwal', 'berjalan', 'terverifikasi', 'tertunda'])->default('terjadwal');
            $table->text('evidence_note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['public_project_id', 'stage_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
