<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sequence_number')->unique();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 40);
            $table->string('action_type', 64);
            $table->string('entity_type', 64);
            $table->string('entity_code', 64);
            $table->string('summary');
            $table->json('payload_snapshot');
            $table->string('prev_hash', 64);
            $table->string('current_hash', 64)->unique();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['entity_type', 'entity_code']);
            $table->index('action_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
