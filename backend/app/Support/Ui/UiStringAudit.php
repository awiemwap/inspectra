<?php
namespace App\Support\Ui;
final class UiStringAudit
{
    public static function inspect(string $root): array
    {
        $warnings = [];
        $patterns = [
            '~->(?:label|title|modalHeading|modalDescription|helperText|placeholder|successNotificationTitle|description)\(\s*[\x27\x22]([A-Za-z][^\x27\x22\r\n]{2,})[\x27\x22]~',
            '~(?:alert|confirm|prompt)\(\s*[\x27\x22]([A-Za-z][^\x27\x22\r\n]{2,})[\x27\x22]~',
            '~(?:placeholder|aria-label|title)=[\x27\x22]([A-Za-z][^\x27\x22{}\r\n]{2,})[\x27\x22]~',
            '~>\s*([A-Za-z][A-Za-z0-9 ,.!?/-]{2,})\s*<~',
        ];
        foreach (['app/Filament','resources/views','resources/js'] as $dir) {
            if (!is_dir("$root/$dir")) continue;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (!$file->isFile() || !preg_match('/\.(php|js|ts|vue)$/', $file->getFilename())) continue;
                $source = str_replace('\\','/',substr($file->getPathname(),strlen($root)+1));
                $content = file_get_contents($file->getPathname());
                foreach ($patterns as $pattern) {
                    preg_match_all($pattern,$content,$matches,PREG_OFFSET_CAPTURE);
                    foreach ($matches[1] as [$candidate,$offset]) {
                        if (in_array(trim($candidate), ['English','Bahasa Indonesia','INSPECTRA','UTC','GPS','QR Code','SLA','PIC'], true)) continue;
                        $line = substr_count(substr($content,0,$offset),"\n")+1;
                        $warnings[] = "$source:$line: ".trim($candidate);
                    }
                }
            }
        }
        return array_values(array_unique($warnings));
    }
}
