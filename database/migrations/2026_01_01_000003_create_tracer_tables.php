<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_profile_id')->unique()->constrained('alumni_profiles')->cascadeOnDelete();
            $table->enum('status', ['bekerja', 'kuliah', 'wirausaha', 'belum_bekerja']);
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });

        Schema::create('tracer_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_submission_id')->constrained('tracer_submissions')->cascadeOnDelete();
            $table->enum('location_scale', ['dalam_kota', 'luar_kota']);
            $table->enum('location_country', ['dalam_negeri', 'luar_negeri']);
            $table->string('field_of_work');
            $table->enum('salary_range', ['<_umr', 'umr_-_5_juta', '5_-_10_juta', '>_10_juta']);
            $table->string('company_name');
            $table->string('position');
            $table->date('start_date');
            $table->boolean('is_linear')->default(false);
            $table->timestamps();
        });

        Schema::create('tracer_studies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_submission_id')->constrained('tracer_submissions')->cascadeOnDelete();
            $table->string('university_name');
            $table->string('study_program')->nullable();
            $table->date('enrollment_date');
            $table->boolean('is_linear')->default(false);
            $table->timestamps();
        });

        Schema::create('tracer_entrepreneurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tracer_submission_id')->constrained('tracer_submissions')->cascadeOnDelete();
            $table->enum('ownership_type', ['sendiri', 'orang_tua']);
            $table->unsignedInteger('employee_count')->default(0);
            $table->enum('monthly_omset_range', ['<_5_juta', '5_-_15_juta', '>_15_juta']);
            $table->string('business_type');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_entrepreneurs');
        Schema::dropIfExists('tracer_studies');
        Schema::dropIfExists('tracer_works');
        Schema::dropIfExists('tracer_submissions');
    }
};
