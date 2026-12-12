<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('school');
        $isSuper = $user->isSuperAdmin();
        $schoolId = $user->school_id;

        $alumniQuery = AlumniProfile::query()
            ->when(!$isSuper, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('school_id', $schoolId)));

        $tracerQuery = TracerSubmission::query()
            ->when(!$isSuper, fn ($q) => $q->whereHas('alumniProfile.user', fn ($u) => $u->where('school_id', $schoolId)));

        $keterserapan = [
            'Bekerja' => (clone $tracerQuery)->where('status', 'bekerja')->count(),
            'Kuliah' => (clone $tracerQuery)->where('status', 'kuliah')->count(),
            'Wirausaha' => (clone $tracerQuery)->where('status', 'wirausaha')->count(),
            'Belum Bekerja' => (clone $tracerQuery)->where('status', 'belum_bekerja')->count(),
        ];

        // 30-day labels
        $days = 14;
        $dates = [];
        for ($i = $days; $i >= 0; $i--) {
            $dates[] = Carbon::now()->subDays($i)->format('Y-m-d');
        }

        $tracerDaily = (clone $tracerQuery)
            ->where('created_at', '>=', Carbon::now()->subDays($days)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $trendTracer = array_map(fn ($d) => (int) ($tracerDaily[$d] ?? 0), $dates);

        if ($isSuper) {
            $kpis = [
                'total_schools' => School::count(),
                'total_users' => User::count(),
                'total_alumni' => (clone $alumniQuery)->count(),
                'tracer_masuk' => (clone $tracerQuery)->count(),
            ];

            $topSchools = DB::table('tracer_submissions')
                ->join('alumni_profiles', 'tracer_submissions.alumni_profile_id', '=', 'alumni_profiles.id')
                ->join('users', 'alumni_profiles.user_id', '=', 'users.id')
                ->join('schools', 'users.school_id', '=', 'schools.id')
                ->selectRaw('schools.name, COUNT(*) as total')
                ->groupBy('schools.name')
                ->orderByDesc('total')
                ->limit(10)
                ->pluck('total', 'name')
                ->toArray();

            return view('admin.dashboard', [
                'isSuper' => true,
                'kpis' => $kpis,
                'keterserapan' => $keterserapan,
                'dates' => array_map(fn ($d) => Carbon::parse($d)->format('d M'), $dates),
                'trendTracer' => $trendTracer,
                'topSchools' => $topSchools,
            ]);
        }

        $kpis = [
            'total_alumni' => (clone $alumniQuery)->count(),
            'tracer_masuk' => (clone $tracerQuery)->count(),
            'loker_aktif' => JobVacancy::visibleTo($user)->active()->count(),
            'event_aktif' => Event::visibleTo($user)->active()->count(),
        ];

        $lamaranDaily = JobApplication::whereHas('user', fn ($u) => $u->where('school_id', $schoolId))
            ->where('created_at', '>=', Carbon::now()->subDays($days)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $eventDaily = EventParticipant::whereHas('user', fn ($u) => $u->where('school_id', $schoolId))
            ->where('created_at', '>=', Carbon::now()->subDays($days)->startOfDay())
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        $salaryRaw = TracerWork::whereHas('submission.alumniProfile.user', fn ($u) => $u->where('school_id', $schoolId))
            ->selectRaw('salary_range, COUNT(*) as c')
            ->groupBy('salary_range')
            ->pluck('c', 'salary_range');

        $salaryChart = [];
        foreach (TracerWork::salaryLabels() as $key => $label) {
            $salaryChart[$label] = (int) ($salaryRaw[$key] ?? 0);
        }

        return view('admin.dashboard', [
            'isSuper' => false,
            'kpis' => $kpis,
            'keterserapan' => $keterserapan,
            'dates' => array_map(fn ($d) => Carbon::parse($d)->format('d M'), $dates),
            'trendTracer' => $trendTracer,
            'trendLamaran' => array_map(fn ($d) => (int) ($lamaranDaily[$d] ?? 0), $dates),
            'trendEvent' => array_map(fn ($d) => (int) ($eventDaily[$d] ?? 0), $dates),
            'salaryChart' => $salaryChart,
        ]);
    }
}
