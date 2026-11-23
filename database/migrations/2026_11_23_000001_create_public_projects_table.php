<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_code', 40)->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 80);
            $table->string('location');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('responsible_agency');
            $table->string('contractor_name');
            $table->integer('fiscal_year')->default(2026);
            $table->unsignedBigInteger('budget_allocated');
            $table->unsignedBigInteger('budget_realized')->default(0);
            $table->unsignedTinyInteger('physical_progress')->default(0);
            $table->unsignedTinyInteger('financial_progress')->default(0);
            $table->enum('status', ['perencanaan', 'berjalan', 'evaluasi', 'selesai', 'bermasalah'])->default('berjalan');
            $table->enum('risk_level', ['rendah', 'sedang', 'tinggi'])->default('rendah');
            $table->date('start_date');
            $table->date('target_end_date');
            $table->text('description');
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'status']);
            $table->index('risk_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_projects');
    }
};
