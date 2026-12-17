<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_projects', function (Blueprint $table) {
            $table->unsignedBigInteger('verified_by')->nullable()->after('last_updated_by')->index();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        Schema::table('citizen_reports', function (Blueprint $table) {
            $table->timestamp('sla_reminded_at')->nullable()->after('sla_deadline')->index();
        });
    }

    public function down(): void
    {
        Schema::table('public_projects', function (Blueprint $table) {
            $table->dropIndex(['verified_by']);
            $table->dropColumn(['verified_by', 'verified_at']);
        });

        Schema::table('citizen_reports', function (Blueprint $table) {
            $table->dropIndex(['sla_reminded_at']);
            $table->dropColumn('sla_reminded_at');
        });
    }
};
