<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->after('name');
            $table->string('nip', 32)->nullable()->after('nik');
            $table->string('unit_kerja', 120)->nullable()->after('agency_name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('status', ['pending', 'active', 'rejected'])->default('pending');
            $table->timestamp('profile_completed_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });

        foreach (DB::table('users')->orderBy('id')->get() as $row) {
            $base = Str::slug(Str::before($row->email, '@'), '.') ?: 'user';
            $candidate = $base;
            $suffix = 1;
            while (DB::table('users')->where('username', $candidate)->exists()) {
                $candidate = $base . $suffix++;
            }

            DB::table('users')->where('id', $row->id)->update([
                'username' => $candidate,
                'status' => 'active',
                'email_verified_at' => $row->email_verified_at ?? now(),
                'profile_completed_at' => now(),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
            $table->enum('role', ['warga', 'petugas', 'auditor', 'admin'])
                ->default('warga')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'admin')->update(['role' => 'warga']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['warga', 'petugas', 'auditor'])->default('warga')->change();
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username', 'nip', 'unit_kerja', 'latitude', 'longitude',
                'status', 'profile_completed_at', 'rejection_reason',
            ]);
        });
    }
};
