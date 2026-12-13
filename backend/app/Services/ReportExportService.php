<?php

namespace App\Services;

use Illuminate\Http\Response;

/**
 * Always regenerate from authorized current data using the applied scope.
 * Read snapshot is closed before encoding. Fresh authorization OUTSIDE
 * that snapshot before any document/response is returned.
 */
final class ReportExportService
{
    private function identity(): array
    {
        return [app(DashboardKpi::class)->authorize(), (string) auth()->id()];
    }

    private function guard(array $identity): void
    {
        abort_unless($this->identity() === $identity, 403);
    }

    public function document(mixed $from, mixed $to, mixed $area, mixed $type, mixed $level): array
    {
        $identity = $this->identity();
        $document = app(ReportSnapshot::class)->capture(function () use ($from, $to, $area, $type, $level, $identity): array {
            $this->guard($identity);
            $report = app(PerformanceDashboard::class)->report($from, $to, $area, $type, $level);
            $areaId = $report['filters']['area'];
            $areaLabel = __('inspectra-ui.all_areas');
            if ($areaId !== '') {
                $options = app(DashboardKpi::class)->areaOptions('', $areaId);
                abort_unless(isset($options['options'][$areaId]), 404);
                $areaLabel = $options['options'][$areaId];
            }

            return app(ReportExportDocument::class)->build($report, $areaLabel);
        });
        // Re-read membership outside the transaction's repeatable snapshot.
        $this->guard($identity);

        return $document;
    }

    public function download(mixed $from, mixed $to, mixed $area, mixed $type, mixed $level, mixed $format): Response
    {
        $identity = $this->identity();
        $writer = app(ReportExportWriters::class);
        $format = $writer->format($format);
        app(\App\Services\Saas\CommercialGate::class)->authorize('reports.'.$format, 'export');
        $document = $this->document($from, $to, $area, $type, $level);
        $bytes = $writer->encode($document, $format);
        // Revocation or subject change during encoding must not deliver data.
        app(\App\Services\Saas\CommercialGate::class)->authorize('reports.'.$format, 'export');
        $this->guard($identity);

        $mime = match ($format) {
            'csv' => 'text/csv; charset=UTF-8',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
        };
        $filename = 'inspectra-'.$document['selection']['report_type'].'-'
            .str_replace(['-', ':', ' '], '', $document['as_of']).'.'.$format;

        // No artifact is stored/addressable. No public or signed download URL.
        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, no-cache, max-age=0, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
