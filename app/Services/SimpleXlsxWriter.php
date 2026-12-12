<?php

namespace App\Services;

use Illuminate\Support\Str;

class SimpleXlsxWriter
{
    /**
     * Menghasilkan file .xlsx standar OpenXML dengan lebar kolom otomatis, border tabel,
     * header gelap, serta gaya khusus kop surat tanpa memerlukan ekstensi ZipArchive.
     *
     * @param  array<int, array<int, string|int|float|null>>  $rows
     */
    public function build(array $rows, string $sheetTitle = 'Laporan', int $kopRowCount = 0): string
    {
        $maxCols = 1;
        foreach ($rows as $row) {
            $maxCols = max($maxCols, count($row));
        }

        // Hitung lebar tiap kolom berdasarkan isi teks terpanjang (minimal 10, maksimal 46)
        $colWidths = array_fill(0, $maxCols, 10);
        $headerRowIndex = $kopRowCount;

        foreach ($rows as $rowIdx => $row) {
            if ($rowIdx < $kopRowCount) {
                continue;
            }
            foreach ($row as $colIdx => $cell) {
                $len = mb_strlen(trim((string) ($cell ?? '')));
                $padded = $len + ($rowIdx === $headerRowIndex ? 5 : 4);
                if ($padded > $colWidths[$colIdx]) {
                    $colWidths[$colIdx] = min(46, $padded);
                }
            }
        }

        $safeSheet = htmlspecialchars(Str::limit(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetTitle) ?: 'Laporan', 28, ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$safeSheet.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        // Styles:
        // 0 = Normal data cell (Calibri 10pt, border tipis #CBD5E1)
        // 1 = Table header cell (Bold putih 10pt, fill navy #0F172A, border gelap)
        // 2 = Kop judul (Bold navy #0B2447 11pt, fill #F1F5F9)
        // 3 = Kop subjudul (Regular #475569 10pt, fill #F8FAFC)
        // 4 = Zebra data cell (Calibri 10pt, fill #F8FAFC, border tipis #CBD5E1)
        // 5 = Spacer kosong tanpa border
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF0B2447"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="5">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="3">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF0F172A"/></left><right style="thin"><color rgb="FF0F172A"/></right><top style="thin"><color rgb="FF0F172A"/></top><bottom style="thin"><color rgb="FF0F172A"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'</cellXfs>'
            .'</styleSheet>';

        $colsXml = '<cols>';
        for ($i = 0; $i < $maxCols; $i++) {
            $colNum = $i + 1;
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$colWidths[$i].'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $freezeRow = $headerRowIndex + 1;
        $sheetViews = '<sheetViews><sheetView tabSelected="1" workbookViewId="0">'
            .'<pane ySplit="'.$freezeRow.'" topLeftCell="A'.($freezeRow + 1).'" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>';

        $sheetData = '<sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $rNum = $rowIndex + 1;
            $isKop = $rowIndex < $kopRowCount;
            $isHeader = $rowIndex === $headerRowIndex;
            $isBlankKop = $isKop && trim((string) ($row[0] ?? '')) === '';
            $ht = $isHeader ? '24' : ($isBlankKop ? '10' : '20');

            $sheetData .= '<row r="'.$rNum.'" ht="'.$ht.'" customHeight="1">';

            $colCountThisRow = $isKop ? 1 : $maxCols;
            for ($colIndex = 0; $colIndex < $colCountThisRow; $colIndex++) {
                $val = $row[$colIndex] ?? '';
                $colLetter = $this->columnLetter($colIndex);

                if ($isBlankKop) {
                    $styleIdx = 5;
                } elseif ($isKop) {
                    $styleIdx = $rowIndex <= 1 ? 2 : 3;
                } elseif ($isHeader) {
                    $styleIdx = 1;
                } else {
                    $styleIdx = (($rowIndex - $headerRowIndex) % 2 === 0) ? 4 : 0;
                }

                $safeVal = ($isKop || $isHeader)
                    ? (string) $val
                    : $this->sanitizeSpreadsheetCell($val);

                // Bersihkan karakter kontrol XML yang tidak valid
                $safeVal = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $safeVal) ?? '';
                $escaped = htmlspecialchars($safeVal, ENT_XML1 | ENT_QUOTES, 'UTF-8');

                $sheetData .= '<c r="'.$colLetter.$rNum.'" t="inlineStr" s="'.$styleIdx.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
            }

            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        $mergeXml = '';
        if ($kopRowCount > 0 && $maxCols > 1) {
            $lastCol = $this->columnLetter($maxCols - 1);
            $merges = [];
            for ($r = 1; $r <= $kopRowCount; $r++) {
                if (trim((string) ($rows[$r - 1][0] ?? '')) !== '') {
                    $merges[] = '<mergeCell ref="A'.$r.':'.$lastCol.$r.'"/>';
                }
            }
            if (! empty($merges)) {
                $mergeXml = '<mergeCells count="'.count($merges).'">'.implode('', $merges).'</mergeCells>';
            }
        }

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$sheetViews
            .$colsXml
            .$sheetData
            .$mergeXml
            .'</worksheet>';

        return $this->packZipStore([
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRels,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $workbookRels,
            'xl/styles.xml' => $styles,
            'xl/worksheets/sheet1.xml' => $worksheet,
        ]);
    }

    public function sanitizeSpreadsheetCell(string|int|float|null $value): string
    {
        $str = (string) ($value ?? '');

        if ($str === '' || $str === '-') {
            return $str;
        }

        if (preg_match('/^[\t\r\n]*[=+\-@]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }

    protected function columnLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65).$letter;
            $index = intdiv($index, 26) - 1;
        }

        return $letter;
    }

    /**
     * Kemas daftar file menjadi arsip PKZIP (metode STORE / 0) standar yang valid
     * dan dapat dibuka langsung oleh Microsoft Excel tanpa ekstensi php_zip.
     *
     * @param  array<string, string>  $files
     */
    protected function packZipStore(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;

        // DOS date/time standar valid
        $dosTime = 0x5421;
        $dosDate = 0x5821;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $size = strlen($content);
            $crc = crc32($content);

            // Local file header (30 bytes + filename)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, // Local file header signature
                20,         // Version needed to extract (2.0)
                0x0800,     // General purpose bit flag (UTF-8 filename)
                0,          // Compression method: 0 = STORE
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLen,
                0           // Extra field length
            );

            $localData .= $localHeader.$name.$content;

            // Central directory file header (46 bytes + filename)
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, // Central file header signature
                20,         // Version made by
                20,         // Version needed to extract
                0x0800,     // UTF-8 filename flag
                0,          // Compression method: 0 = STORE
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLen,
                0,          // Extra field length
                0,          // File comment length
                0,          // Disk number start
                0,          // Internal file attributes
                0,          // External file attributes
                $offset     // Relative offset of local header
            ).$name;

            $offset += strlen($localHeader) + $nameLen + $size;
        }

        $count = count($files);
        $cdSize = strlen($centralDir);

        // End of central directory record (22 bytes)
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50, // End of central dir signature
            0,          // Number of this disk
            0,          // Disk where central directory starts
            $count,     // Entries on this disk
            $count,     // Total entries
            $cdSize,    // Size of central directory
            $offset,    // Offset of start of central directory
            0           // Comment length
        );

        return $localData.$centralDir.$eocd;
    }
}
