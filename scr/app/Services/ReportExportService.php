<?php

namespace App\Services;

class ReportExportService
{
    public function generate(
        string $filename,
        string $title,
        string $from,
        string $to,
        string $exportedBy,
        array $headers,
        array $rows,
        array $types,
        array $totals
    ): array {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $exportedAt = (new \DateTimeImmutable('now', $timezone))->format('d/m/Y H:i');
        $range = 'Từ ' . $this->formatDate($from) . ' đến ' . $this->formatDate($to)
            . ' - Xuất lúc ' . $exportedAt . ' bởi ' . $exportedBy;
        $title = mb_strtoupper(
            $title . ' - ' . (string) site_config('business_name', 'Sân Cầu Lông Minh Thu'),
            'UTF-8'
        );

        if (class_exists(\ZipArchive::class)) {
            return [
                'filename' => $filename . '.xlsx',
                'content_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'content' => $this->createXlsx($title, $range, $headers, $rows, $types, $totals),
            ];
        }

        return [
            'filename' => $filename . '.csv',
            'content_type' => 'text/csv; charset=UTF-8',
            'content' => $this->createCsv($title, $range, $headers, $rows, $types, $totals),
        ];
    }

    private function createXlsx(string $title, string $range, array $headers, array $rows, array $types, array $totals): string
    {
        $columnCount = count($headers);
        $lastColumn = $this->columnName($columnCount);
        $totalRow = 5 + count($rows);
        $sheetRows = [];
        $sheetRows[] = '<row r="1" ht="30" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>'
            . $this->xml($title) . '</t></is></c></row>';
        $sheetRows[] = '<row r="2" ht="22" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>'
            . $this->xml($range) . '</t></is></c></row>';
        $sheetRows[] = '<row r="3"/>';

        $headerCells = [];
        foreach ($headers as $index => $header) {
            $headerCells[] = '<c r="' . $this->columnName($index + 1) . '4" s="3" t="inlineStr"><is><t>'
                . $this->xml((string) $header) . '</t></is></c>';
        }
        $sheetRows[] = '<row r="4" ht="25" customHeight="1">' . implode('', $headerCells) . '</row>';

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = 5 + $rowIndex;
            $cells = [];
            foreach ($headers as $columnIndex => $_header) {
                $type = $types[$columnIndex] ?? 'text';
                $value = $row[$columnIndex] ?? '';
                $cells[] = $this->xlsxCell(
                    $this->columnName($columnIndex + 1) . $rowNumber,
                    $value,
                    $type,
                    ($rowIndex % 2) === 1
                );
            }
            $sheetRows[] = '<row r="' . $rowNumber . '">' . implode('', $cells) . '</row>';
        }

        $totalCells = [];
        foreach ($headers as $columnIndex => $_header) {
            $type = $types[$columnIndex] ?? 'text';
            $value = $totals[$columnIndex] ?? '';
            if ($columnIndex === 0) {
                $value = 'TỔNG CỘNG';
            }
            $totalCells[] = $this->xlsxCell(
                $this->columnName($columnIndex + 1) . $totalRow,
                $value,
                $type,
                false,
                true
            );
        }
        $sheetRows[] = '<row r="' . $totalRow . '" ht="23" customHeight="1">' . implode('', $totalCells) . '</row>';

        $widths = [];
        foreach ($headers as $index => $header) {
            $length = mb_strlen((string) $header);
            if ($index === 0) {
                $length = max($length, mb_strlen('TỔNG CỘNG'));
            }
            foreach ($rows as $row) {
                $length = max($length, mb_strlen((string) ($row[$index] ?? '')));
            }
            $widths[] = '<col min="' . ($index + 1) . '" max="' . ($index + 1) . '" width="'
                . min(60, max(10, $length + 2)) . '" customWidth="1"/>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $lastColumn . $totalRow . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . implode('', $widths) . '</cols>'
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<mergeCells count="1"><mergeCell ref="A1:' . $lastColumn . '1"/></mergeCells>'
            . '<autoFilter ref="A4:' . $lastColumn . max(4, $totalRow - 1) . '"/>'
            . '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '</worksheet>';

        $tempPath = tempnam(sys_get_temp_dir(), 'report_xlsx_');
        if ($tempPath === false) {
            throw new \RuntimeException('Không tạo được tệp Excel tạm.');
        }

        $zip = new \ZipArchive();
        $opened = $zip->open($tempPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($opened !== true) {
            unlink($tempPath);
            throw new \RuntimeException('Không mở được gói Excel để ghi.');
        }

        $closed = false;
        try {
            $files = [
                '[Content_Types].xml' => $this->contentTypesXml(),
                '_rels/.rels' => $this->rootRelationshipsXml(),
                'xl/workbook.xml' => $this->workbookXml(),
                'xl/_rels/workbook.xml.rels' => $this->workbookRelationshipsXml(),
                'xl/styles.xml' => $this->stylesXml(),
                'xl/worksheets/sheet1.xml' => $sheet,
            ];
            foreach ($files as $path => $content) {
                if (! $zip->addFromString($path, $content)) {
                    throw new \RuntimeException('Không thể ghi thành phần Excel: ' . $path);
                }
            }
            if (! $zip->close()) {
                throw new \RuntimeException('Không thể hoàn tất tệp Excel.');
            }
            $closed = true;
            $content = file_get_contents($tempPath);
            if ($content === false) {
                throw new \RuntimeException('Không thể đọc lại tệp Excel vừa tạo.');
            }

            return $content;
        } finally {
            if (! $closed) {
                $zip->close();
            }
            if (is_file($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    private function xlsxCell(string $reference, $value, string $type, bool $alternate, bool $total = false): string
    {
        if ($type === 'text' || $value === '' || $value === null || ($total && ! is_numeric($value))) {
            $style = $total ? 12 : ($alternate ? 8 : 4);

            return '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
                . $this->xml((string) $value) . '</t></is></c>';
        }

        $style = match (true) {
            $total => $type === 'percent' ? 14 : 13,
            $type === 'date' => $alternate ? 9 : 5,
            $type === 'percent' => $alternate ? 11 : 7,
            default => $alternate ? 10 : 6,
        };
        $numeric = match ($type) {
            'date' => $this->excelDate((string) $value),
            'percent' => is_numeric($value) ? (float) $value / 100 : 0,
            default => is_numeric($value) ? (float) $value : 0,
        };

        return '<c r="' . $reference . '" s="' . $style . '"><v>'
            . rtrim(rtrim(sprintf('%.15F', $numeric), '0'), '.') . '</v></c>';
    }

    private function createCsv(string $title, string $range, array $headers, array $rows, array $types, array $totals): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Không thể tạo CSV tạm.');
        }
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, [$title], ';', '"', '');
        fputcsv($stream, [$range], ';', '"', '');
        fputcsv($stream, [], ';', '"', '');
        fputcsv($stream, $headers, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, $this->formatCsvRow($row, $types), ';', '"', '');
        }
        $totals[0] = 'TỔNG CỘNG';
        fputcsv($stream, $this->formatCsvRow($totals, $types), ';', '"', '');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        if ($content === false) {
            throw new \RuntimeException('Không thể đọc CSV vừa tạo.');
        }

        return $content;
    }

    private function formatCsvRow(array $row, array $types): array
    {
        $formatted = [];
        foreach ($row as $index => $value) {
            $type = $types[$index] ?? 'text';
            if ($type === 'date' && $value !== '' && $value !== null) {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                $value = $date ? $date->format('d/m/Y') : (string) $value;
            } elseif (in_array($type, ['money', 'number'], true) && is_numeric($value)) {
                $value = number_format((float) $value, 0, '', '');
            } elseif ($type === 'percent' && is_numeric($value)) {
                $value = number_format((float) $value, 2, ',', '.') . '%';
            }
            $value = (string) $value;
            if ($value !== '' && preg_match('/^[=+\-@]/', $value) === 1) {
                $value = "'" . $value;
            }
            $formatted[] = $value;
        }

        return $formatted;
    }

    private function excelDate(string $value): int
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10), new \DateTimeZone('UTC'));
        if ($date === false) {
            throw new \InvalidArgumentException('Ngày xuất báo cáo không hợp lệ.');
        }
        $epoch = new \DateTimeImmutable('1899-12-30', new \DateTimeZone('UTC'));

        return (int) (($date->getTimestamp() - $epoch->getTimestamp()) / 86400);
    }

    private function formatDate(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed ? $parsed->format('d/m/Y') : $date;
    }

    private function columnName(int $column): string
    {
        $name = '';
        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)) . $name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Báo cáo" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/><numFmt numFmtId="166" formatCode="0.00%"/></numFmts>'
            . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font><font><i/><color rgb="FF5C6770"/><sz val="10"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF4F6F5"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF198754"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD3DDD6"/></left><right style="thin"><color rgb="FFD3DDD6"/></right><top style="thin"><color rgb="FFD3DDD6"/></top><bottom style="thin"><color rgb="FFD3DDD6"/></bottom><diagonal/></border><border><left/><right/><top style="medium"><color rgb="FF198754"/></top><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="15">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="1" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="1" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="1" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="0" fillId="1" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="2" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="1" fillId="0" borderId="2" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
