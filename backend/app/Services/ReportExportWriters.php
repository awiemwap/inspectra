<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Bounded, fixed report formats. No rendering of arbitrary HTML, no formulas,
 * no external Office relationships, no public or temporary export files.
 */
final class ReportExportWriters
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];
    public const MAX_INPUT_BYTES = 3 * 1024 * 1024;
    public const MAX_OUTPUT_BYTES = 8 * 1024 * 1024;

    public function format(mixed $format): string
    {
        if (!is_string($format) || !in_array($format, self::FORMATS, true)) {
            throw ValidationException::withMessages(['exportFormat' => __('inspectra-ui.exp_invalid_format')]);
        }

        return $format;
    }

    public function encode(array $document, mixed $format): string
    {
        $format = $this->format($format);
        $this->validate($document);
        $bytes = match ($format) {
            'csv' => $this->csv($document),
            'xlsx' => $this->xlsx($document),
            'pdf' => app(ReportPdfWriter::class)->write($document),
        };
        abort_if(strlen($bytes) > self::MAX_OUTPUT_BYTES, 422, __('inspectra-ui.exp_limit'));

        return $bytes;
    }

    private function validate(array $document): void
    {
        abort_if(count($document['rows']) > ReportExportDocument::MAX_ROWS || count($document['headers']) !== 8, 422, __('inspectra-ui.exp_limit'));
        $bytes = 0;
        foreach ([$document['headers'], ...$document['rows']] as $row) {
            abort_unless(count($row) === 8 && array_is_list($row), 422);
            foreach ($row as $value) {
                if (is_string($value)) {
                    $length = strlen($value);
                    abort_if(!mb_check_encoding($value, 'UTF-8') || $length > ReportExportDocument::MAX_TEXT_BYTES, 422, __('inspectra-ui.exp_limit'));
                    $bytes += $length;
                } else {
                    abort_unless($value === null || is_int($value) || (is_float($value) && is_finite($value)), 422);
                    $bytes += 24;
                }
                abort_if($bytes > self::MAX_INPUT_BYTES, 422, __('inspectra-ui.exp_limit'));
            }
        }
    }

    private function csv(array $document): string
    {
        $stream = fopen('php://memory', 'w+b');
        abort_unless(is_resource($stream), 503, __('inspectra-ui.exp_unavailable'));
        try {
            fwrite($stream, "\xEF\xBB\xBF");
            foreach ([$document['headers'], ...$document['rows']] as $row) {
                $safe = array_map(static function ($cell) {
                    if (is_string($cell)) {
                        return FindingAnalytics::csvCell($cell);
                    }

                    return $cell === null ? '' : json_encode($cell, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
                }, $row);
                abort_if(fputcsv($stream, $safe, ',', '"', '') === false, 503, __('inspectra-ui.exp_unavailable'));
            }
            rewind($stream);
            $result = stream_get_contents($stream);
            abort_unless(is_string($result), 503, __('inspectra-ui.exp_unavailable'));

            return $result;
        } finally {
            fclose($stream);
        }
    }

    // Fixed minimal OOXML workbook. All user-sourced strings use inlineStr,
    // never formulas or numeric coercion. Null is a blank cell. Percentages
    // remain numeric 0..100 alongside a separate unit column.
    private const CONTENT_TYPES = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML;

    private const ROOT_RELS = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

    private const WORKBOOK = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<bookViews><workbookView activeTab="0"/></bookViews>
<sheets><sheet name="INSPECTRA" sheetId="1" r:id="rId1"/></sheets>
</workbook>
XML;

    private const WORKBOOK_RELS = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;

    private const STYLES = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>
<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1F4E78"/><bgColor indexed="64"/></patternFill></fill></fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;

    private const SHEET_START = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<dimension ref="A1:H__LAST__"/>
<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews>
<sheetFormatPr defaultRowHeight="15"/>
<cols><col min="1" max="1" width="19" customWidth="1"/><col min="2" max="2" width="30" customWidth="1"/><col min="3" max="3" width="30" customWidth="1"/><col min="4" max="4" width="65" customWidth="1"/><col min="5" max="5" width="28" customWidth="1"/><col min="6" max="6" width="42" customWidth="1"/><col min="7" max="7" width="40" customWidth="1"/><col min="8" max="8" width="12" customWidth="1"/></cols>
<sheetData>
XML;

    private function xmlText(string $text): string
    {
        // XML 1.0 cannot contain some control characters. Replace them
        // visibly rather than producing a malformed sheet. Escape Excel's
        // reserved _xHHHH_ syntax so literal text stays literal.
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', "\u{FFFD}", $text);
        abort_unless(is_string($text), 422, __('inspectra-ui.exp_limit'));
        $text = preg_replace('/_(?=x[0-9A-Fa-f]{4}_)/i', '_x005F_', $text);
        abort_unless(is_string($text), 422, __('inspectra-ui.exp_limit'));

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function xlsx(array $document): string
    {
        $sheet = str_replace('__LAST__', (string) (count($document['rows']) + 1), self::SHEET_START);
        foreach ([$document['headers'], ...$document['rows']] as $index => $row) {
            $number = $index + 1;
            $sheet .= '<row r="'.$number.'">';
            foreach ($row as $column => $value) {
                $ref = chr(65 + $column).$number;
                $style = $index === 0 ? ' s="1"' : '';
                if ($value === null) {
                    $sheet .= '<c r="'.$ref.'"'.$style.'/>';
                } elseif (is_string($value)) {
                    $sheet .= '<c r="'.$ref.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'.$this->xmlText($value).'</t></is></c>';
                } else {
                    $sheet .= '<c r="'.$ref.'"'.$style.' t="n"><v>'.json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION).'</v></c>';
                }
            }
            $sheet .= '</row>';
            abort_if(strlen($sheet) > self::MAX_OUTPUT_BYTES, 422, __('inspectra-ui.exp_limit'));
        }
        $sheet .= '</sheetData><autoFilter ref="A1:H'.(count($document['rows']) + 1).'"/></worksheet>';

        // Six fixed members, stored (uncompressed) ZIP, standard local and
        // central directory headers. This avoids temp-file retention and
        // arbitrary paths or dependency/API changes.
        return $this->storedZip([
            '[Content_Types].xml' => self::CONTENT_TYPES,
            '_rels/.rels' => self::ROOT_RELS,
            'xl/workbook.xml' => self::WORKBOOK,
            'xl/_rels/workbook.xml.rels' => self::WORKBOOK_RELS,
            'xl/styles.xml' => self::STYLES,
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private function storedZip(array $parts): string
    {
        $local = '';
        $central = '';
        foreach ($parts as $name => $content) {
            $size = strlen($content);
            $nameSize = strlen($name);
            $offset = strlen($local);
            $crc = crc32($content);
            // 1980-01-01 00:00:00 DOS timestamp, no compression/extras.
            $local .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 0x21, $crc, $size, $size, $nameSize, 0).$name.$content;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 0x21, $crc, $size, $size, $nameSize, 0, 0, 0, 0, 0, $offset).$name;
        }

        return $local.$central.pack('VvvvvVVv', 0x06054b50, 0, 0, count($parts), count($parts), strlen($central), strlen($local), 0);
    }
}
