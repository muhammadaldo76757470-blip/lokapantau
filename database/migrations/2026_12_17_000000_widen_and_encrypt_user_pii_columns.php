<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
            $table->text('kk')->nullable()->change();
            $table->text('nip')->nullable()->change();
        });

        foreach (DB::table('users')->select(['id', 'nik', 'kk', 'nip'])->orderBy('id')->get() as $row) {
            $updates = [];

            foreach (['nik', 'kk', 'nip'] as $column) {
                $value = $row->{$column};

                if ($value === null || $value === '') {
                    continue;
                }

                if ($this->looksEncrypted((string) $value)) {
                    continue;
                }

                $updates[$column] = Crypt::encryptString((string) $value);
            }

            if ($updates !== []) {
                DB::table('users')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('users')->select(['id', 'nik', 'kk', 'nip'])->orderBy('id')->get() as $row) {
            $updates = [];

            foreach (['nik', 'kk', 'nip'] as $column) {
                $value = $row->{$column};

                if ($value === null || $value === '') {
                    continue;
                }

                try {
                    $updates[$column] = Crypt::decryptString((string) $value);
                } catch (Throwable) {
                    // Biarkan nilai lama apa adanya bila bukan ciphertext.
                }
            }

            if ($updates !== []) {
                DB::table('users')->where('id', $row->id)->update($updates);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 32)->nullable()->change();
            $table->string('kk', 32)->nullable()->change();
            $table->string('nip', 32)->nullable()->change();
        });
    }

    private function looksEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
};
