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
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE job_applications MODIFY COLUMN status ENUM('pending','reviewed','forwarded','accepted','rejected') NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('job_applications', function (Blueprint $table) {
                $table->string('status', 30)->default('pending')->change();
            });
        }

        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->string('hrd_token', 64)->nullable()->unique()->after('expires_at');
            $table->boolean('hrd_token_enabled')->default(false)->after('hrd_token');
        });

        Schema::table('event_participants', function (Blueprint $table) {
            $table->string('ticket_code', 32)->nullable()->unique()->after('status');
            $table->timestamp('checked_in_at')->nullable()->after('ticket_code');
        });

        // Backfill ticket_code untuk peserta yang sudah terdaftar sebelumnya
        DB::table('event_participants')
            ->whereNull('ticket_code')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('event_participants')
                        ->where('id', $row->id)
                        ->update([
                            'ticket_code' => 'LCK-'.strtoupper(Str::random(8)),
                            'checked_in_at' => $row->status === 'attended' ? ($row->updated_at ?? now()) : null,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('event_participants', function (Blueprint $table) {
            $table->dropUnique(['ticket_code']);
            $table->dropColumn(['ticket_code', 'checked_in_at']);
        });

        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->dropUnique(['hrd_token']);
            $table->dropColumn(['hrd_token', 'hrd_token_enabled']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::table('job_applications')->where('status', 'forwarded')->update(['status' => 'reviewed']);
            DB::statement("ALTER TABLE job_applications MODIFY COLUMN status ENUM('pending','reviewed','accepted','rejected') NOT NULL DEFAULT 'pending'");
        }
    }
};
