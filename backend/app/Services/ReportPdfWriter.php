<?php

namespace App\Services;

/**
 * Fixed, text-only A4 PDF (no HTML/JS, external resources, embedded files or
 * links). Base-14 Courier/WinAnsi, with visible code-point notation for
 * unsupported characters. CSV/XLSX remain the full-Unicode alternatives.
 */
final class ReportPdfWriter
{
    private const WIDTH = 94;
    private const PAGE_LINES = 62;
    private const MAX_PAGES = 150;

    private function plain(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
        if (preg_match('/\A[\x20-\x7E]*\z/', $value) === 1) {
            return $value;
        }
        $out = '';
        foreach (preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
            $code = mb_ord($char, 'UTF-8');
            if ($code >= 32 && $code <= 126) {
                $out .= $char;
                continue;
            }
            $ansi = mb_convert_encoding($char, 'Windows-1252', 'UTF-8');
            if ($code >= 160 && strlen($ansi) === 1 && mb_convert_encoding($ansi, 'UTF-8', 'Windows-1252') === $char) {
                $out .= $ansi;
            } else {
                $out .= sprintf('[U+%04X]', $code);
            }
        }

        return $out;
    }

    private function wrap(string $text, int $width): array
    {
        return explode("\n", wordwrap($this->plain($text), $width, "\n", true));
    }

    private function literal(string $text): string
    {
        // Every non-ASCII byte uses a 3-digit octal PDF string escape.
        // Parentheses/backslashes escape regardless of source data.
        $out = '';
        for ($i = 0, $n = strlen($text); $i < $n; $i++) {
            $byte = ord($text[$i]);
            $out .= match (true) {
                $byte < 32 || $byte > 126 => sprintf('\\%03o', $byte),
                in_array($text[$i], ['\\', '(', ')'], true) => '\\'.$text[$i],
                default => $text[$i],
            };
        }

        return '('.$out.')';
    }

    private function value(mixed $value, string $unit): string
    {
        if ($value === null) {
            return 'N/A';
        }
        if (is_int($value) || is_float($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION).$unit;
        }

        return $value;
    }

    public function write(array $document): string
    {
        $pages = [];
        $lines = [];
        $section = null;
        $group = null;
        $context = '';
        $append = function (string $line) use (&$pages, &$lines, &$context): void {
            if (count($lines) >= self::PAGE_LINES) {
                $pages[] = $lines;
                abort_if(count($pages) >= self::MAX_PAGES, 422, __('inspectra-ui.exp_limit'));
                $lines = [];
                if ($context !== '') {
                    // Context is only a repeated breadcrumb; full group text
                    // remains in body lines, even when the group spans pages.
                    $lines[] = substr($context, 0, self::WIDTH - 3).(strlen($context) > self::WIDTH - 3 ? '...' : '');
                }
            }
            $lines[] = $line;
        };
        foreach ($document['rows'] as $row) {
            [$sectionCode, $sectionLabel, $groupId, $groupLabel, , $metric, $value, $unit] = $row;
            $groupKey = $sectionCode."\0".$groupId."\0".$groupLabel;
            if ($section !== $sectionCode) {
                $section = $sectionCode;
                $group = null;
                $context = $this->plain('== '.$sectionLabel.' ==');
                $append('');
                foreach ($this->wrap('== '.$sectionLabel.' ==', self::WIDTH) as $line) {
                    $append($line);
                }
            }
            if ($group !== $groupKey) {
                $group = $groupKey;
                $heading = trim($groupLabel.($groupId !== '' ? ' ['.$groupId.']' : ''));
                $context = $this->plain($sectionLabel.($heading !== '' ? ' | '.$heading : ''));
                if ($heading !== '') {
                    foreach ($this->wrap($heading, self::WIDTH) as $line) {
                        $append($line);
                    }
                }
            }
            $left = $this->wrap($metric, 43);
            $right = $this->wrap($this->value($value, $unit), 48);
            for ($i = 0, $n = max(count($left), count($right)); $i < $n; $i++) {
                $append(str_pad($left[$i] ?? '', 43).' | '.($right[$i] ?? ''));
            }
        }
        if ($lines !== [] || $pages === []) {
            $pages[] = $lines;
        }
        abort_if(count($pages) > self::MAX_PAGES, 422, __('inspectra-ui.exp_limit'));

        // Base-14 font and fixed page objects with byte-accurate xref offsets.
        // No source text is interpolated anywhere except escaped Tj strings.
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        foreach ($pages as $index => $body) {
            $page = 5 + 2 * $index;
            $content = $page + 1;
            $kids[] = $page.' 0 R';
            $heading = substr($this->plain('INSPECTRA | '.$document['title'].' | '.$document['as_of'].' UTC'), 0, 90);
            $footer = 'INSPECTRA | '.($index + 1).' / '.count($pages);
            $stream = "BT /F2 11 Tf 36 806 Td ".$this->literal($heading)." Tj ET\n";
            $stream .= "0.3 G 36 790 m 559 790 l S\n";
            $stream .= "BT /F1 9 Tf 11 TL 36 776 Td\n";
            foreach ($body as $line) {
                $stream .= $this->literal($line)." Tj T*\n";
            }
            $stream .= "ET\n0.3 G 36 55 m 559 55 l S\n";
            $stream .= "BT /F1 9 Tf 36 37 Td ".$this->literal($footer)." Tj ET\n";
            $objects[$page] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$content.' 0 R >>';
            $objects[$content] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($pages).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";

        return $pdf;
    }
}
