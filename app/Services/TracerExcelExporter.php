<?php

namespace App\Services;

use App\Models\TracerEntrepreneur;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TracerExcelExporter
{
    public function __construct(protected SimpleXlsxWriter $xlsxWriter) {}

    public function download(User $user): Response
    {
        $dataRows = $this->buildRows($user);
        $schoolScope = $user->isSuperAdmin()
            ? 'Seluruh SMK Mitra Jawa Tengah'
            : ($user->school?->name ?? 'Sekolah Mitra');

        $kopRows = [
            ['PEMERINTAH PROVINSI JAWA TENGAH - DINAS PENDIDIKAN DAN KEBUDAYAAN'],
            ['BURSA KERJA KHUSUS (BKK) LACAK.APP | LAPORAN HASIL TRACER STUDY'],
            ['Lingkup: '.$schoolScope.' | Dicetak: '.now()->format('d M Y, H:i').' WIB'],
            [''],
        ];

        $binary = $this->xlsxWriter->build(
            array_merge($kopRows, $dataRows),
            'Tracer Study',
            count($kopRows)
        );
        $baseName = 'lacakapp-tracer-study-'.date('Ymd-His');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$baseName.'.xlsx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<int, array<int, string|int>>
     */
    protected function buildRows(User $user): array
    {
        $query = TracerSubmission::with([
            'alumniProfile.user.school',
            'alumniProfile.major',
            'work',
            'study',
            'entrepreneur',
        ])
            ->latest('submitted_at')
            ->orderBy('id');

        if (! $user->isSuperAdmin()) {
            $query->forUserSchool($user);
        }

        $salaryLabels = TracerWork::salaryLabels();
        $omsetLabels = TracerEntrepreneur::omsetLabels();

        $rows = [[
            'ID',
            'Asal Sekolah',
            'Nama Alumni',
            'NISN',
            'Email',
            'Jurusan',
            'Tahun Lulus',
            'Status Tracer',
            'Tanggal Lapor',
            'Pekerjaan - Skala Lokasi',
            'Pekerjaan - Negara',
            'Pekerjaan - Bidang',
            'Pekerjaan - Perusahaan',
            'Pekerjaan - Posisi',
            'Pekerjaan - Rentang Gaji',
            'Pekerjaan - Tanggal Mulai',
            'Kuliah - Perguruan Tinggi',
            'Kuliah - Prodi',
            'Kuliah - Tanggal Masuk',
            'Usaha - Kepemilikan',
            'Usaha - Bidang Bisnis',
            'Usaha - Jml Karyawan',
            'Usaha - Omset Bulanan',
            'Linearitas Jurusan',
            'Catatan (Belum Bekerja)',
        ]];

        foreach ($query->lazy(500) as $row) {
            $profile = $row->alumniProfile;
            $alumni = $profile?->user;
            $work = $row->work;
            $study = $row->study;
            $ent = $row->entrepreneur;

            $linear = '-';
            if ($row->status === 'bekerja' && $work) {
                $linear = $work->is_linear ? 'Linear' : 'Tidak Linear';
            } elseif ($row->status === 'kuliah' && $study) {
                $linear = $study->is_linear ? 'Linear' : 'Tidak Linear';
            }

            $rows[] = [
                (string) $row->id,
                $alumni?->school?->name ?? '-',
                $alumni?->name ?? '-',
                $alumni?->nisn ?? '-',
                $alumni?->email ?? '-',
                $profile?->major?->name ?? '-',
                (string) ($profile?->graduation_year ?? '-'),
                $row->statusLabel(),
                $row->submitted_at?->format('d M Y, H:i') ?? '-',
                $work ? Str::title(str_replace('_', ' ', $work->location_scale)) : '-',
                $work ? Str::title(str_replace('_', ' ', $work->location_country)) : '-',
                $work->field_of_work ?? '-',
                $work->company_name ?? '-',
                $work->position ?? '-',
                $work ? ($salaryLabels[$work->salary_range] ?? $work->salary_range) : '-',
                $work?->start_date?->format('d M Y') ?? '-',
                $study->university_name ?? '-',
                $study->study_program ?? '-',
                $study?->enrollment_date?->format('d M Y') ?? '-',
                $ent ? ($ent->ownership_type === 'sendiri' ? 'Milik Sendiri' : 'Milik Orang Tua/Keluarga') : '-',
                $ent->business_type ?? '-',
                $ent ? (string) $ent->employee_count : '-',
                $ent ? ($omsetLabels[$ent->monthly_omset_range] ?? $ent->monthly_omset_range) : '-',
                $linear,
                $row->notes ?? '-',
            ];
        }

        return $rows;
    }
}
