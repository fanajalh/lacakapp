<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'school_id'], 'users_role_school_idx');
            $table->index(['school_id', 'role', 'name'], 'users_school_role_name_idx');
        });

        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->index(['school_id', 'major_id', 'created_at'], 'ap_school_major_created_idx');
            $table->index(['major_id', 'graduation_year'], 'ap_major_grad_idx');
        });

        Schema::table('tracer_works', function (Blueprint $table): void {
            $table->index(['tracer_submission_id', 'is_linear'], 'tw_sub_linear_idx');
            $table->index(['salary_range'], 'tw_salary_idx');
        });

        Schema::table('tracer_studies', function (Blueprint $table): void {
            $table->index(['tracer_submission_id', 'is_linear'], 'ts_sub_linear_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->index(['school_id', 'job_vacancy_id', 'status'], 'ja_school_job_status_idx');
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->index(['event_id', 'status', 'created_at'], 'ep_event_status_created_idx');
        });

        Schema::table('news', function (Blueprint $table): void {
            $table->index(['school_id', 'is_published', 'published_at'], 'news_school_pub_date_idx');
            $table->index(['category', 'is_published', 'published_at'], 'news_cat_pub_date_idx');
        });

        Schema::table('otp_codes', function (Blueprint $table): void {
            $table->index(['user_id', 'context', 'expires_at'], 'otp_user_ctx_exp_idx');
        });
    }

    public function down(): void
    {
        Schema::table('otp_codes', function (Blueprint $table): void {
            $table->dropIndex('otp_user_ctx_exp_idx');
        });

        Schema::table('news', function (Blueprint $table): void {
            $table->dropIndex('news_school_pub_date_idx');
            $table->dropIndex('news_cat_pub_date_idx');
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->dropIndex('ep_event_status_created_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropIndex('ja_school_job_status_idx');
        });

        Schema::table('tracer_studies', function (Blueprint $table): void {
            $table->dropIndex('ts_sub_linear_idx');
        });

        Schema::table('tracer_works', function (Blueprint $table): void {
            $table->dropIndex('tw_sub_linear_idx');
            $table->dropIndex('tw_salary_idx');
        });

        Schema::table('alumni_profiles', function (Blueprint $table): void {
            $table->dropIndex('ap_school_major_created_idx');
            $table->dropIndex('ap_major_grad_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_school_idx');
            $table->dropIndex('users_school_role_name_idx');
        });
    }
};
