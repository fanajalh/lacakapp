<?php

namespace App\Services;

use App\Models\TracerEntrepreneur;
use App\Models\TracerSubmission;
use App\Models\TracerWork;
use App\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

class TracerExcelExporter
{
    public function download(User $user): Response
    {
        $rows = $this->buildRows($user);
        $baseName = 'lacakapp-tracer-study-' . date('Ymd-His');

        if (class_exists(ZipArchive::class)) {
            $binary = $this->buildXlsx($rows);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $baseName . '.xlsx"',
            ]);
        }

        // Fallback CSV UTF-8 BOM (terbuka rapi di Excel)
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $baseName . '.csv"',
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
        ])->latest('submitted_at');

        if (!$user->isSuperAdmin()) {
            $query->whereHas('alumniProfile.user', fn ($q) => $q->where('school_id', $user->school_id));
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

        foreach ($query->cursor() as $row) {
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
                $row->submitted_at?->format('Y-m-d H:i:s') ?? '-',
                $work ? Str::title(str_replace('_', ' ', $work->location_scale)) : '-',
                $work ? Str::title(str_replace('_', ' ', $work->location_country)) : '-',
                $work->field_of_work ?? '-',
                $work->company_name ?? '-',
                $work->position ?? '-',
                $work ? ($salaryLabels[$work->salary_range] ?? $work->salary_range) : '-',
                $work?->start_date?->format('Y-m-d') ?? '-',
                $study->university_name ?? '-',
                $study->study_program ?? '-',
                $study?->enrollment_date?->format('Y-m-d') ?? '-',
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

    /**
     * Menghasilkan file .xlsx standar OpenXML tanpa dependensi eksternal.
     *
     * @param array<int, array<int, string|int>> $rows
     */
    protected function buildXlsx(array $rows): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Tracer Study" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>');

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $rNum = $rowIndex + 1;
            $style = $rowIndex === 0 ? ' s="1"' : '';
            $sheetXml .= '<row r="' . $rNum . '">';
            foreach ($row as $colIndex => $val) {
                $colLetter = $this->columnLetter($colIndex);
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetXml .= '<c r="' . $colLetter . $rNum . '" t="inlineStr"' . $style . '><is><t>' . $escaped . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary ?: '';
    }

    protected function columnLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }

        return $letter;
    }
}
