<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('user_id')->constrained('schools')->cascadeOnDelete();
            $table->index(['school_id', 'created_at']);
            $table->index(['school_id', 'graduation_year']);
        });

        Schema::table('tracer_submissions', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('alumni_profile_id')->constrained('schools')->cascadeOnDelete();
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'created_at']);
            $table->index(['school_id', 'submitted_at']);
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('user_id')->constrained('schools')->cascadeOnDelete();
            $table->index(['school_id', 'status', 'created_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->foreignId('school_id')->nullable()->after('user_id')->constrained('schools')->cascadeOnDelete();
            $table->index(['school_id', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['school_id', 'role', 'created_at']);
        });

        // Backfill school_id dari relasi user / alumni_profile yang sudah ada
        DB::statement('UPDATE alumni_profiles SET school_id = (SELECT school_id FROM users WHERE users.id = alumni_profiles.user_id) WHERE school_id IS NULL');
        DB::statement('UPDATE tracer_submissions SET school_id = (SELECT school_id FROM alumni_profiles WHERE alumni_profiles.id = tracer_submissions.alumni_profile_id) WHERE school_id IS NULL');
        DB::statement('UPDATE job_applications SET school_id = (SELECT school_id FROM users WHERE users.id = job_applications.user_id) WHERE school_id IS NULL');
        DB::statement('UPDATE event_participants SET school_id = (SELECT school_id FROM users WHERE users.id = event_participants.user_id) WHERE school_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['school_id', 'role', 'created_at']);
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'created_at']);
            $table->dropColumn('school_id');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'status', 'created_at']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropColumn('school_id');
        });

        Schema::table('tracer_submissions', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'status']);
            $table->dropIndex(['school_id', 'created_at']);
            $table->dropIndex(['school_id', 'submitted_at']);
            $table->dropColumn('school_id');
        });

        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id', 'created_at']);
            $table->dropIndex(['school_id', 'graduation_year']);
            $table->dropColumn('school_id');
        });
    }
};
