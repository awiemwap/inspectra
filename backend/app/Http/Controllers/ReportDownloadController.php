<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportExportService;
use App\Services\ReportExportToken;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * POST-only, web CSRF/auth/throttle. Route tenant is untrusted until fresh
 * membership activation; the encrypted scope must match actor and tenant.
 */
final class ReportDownloadController
{
    public function __invoke(Request $request, string $tenant): Response
    {
        \App\Services\LegacyInspectionModules::guard();
        $context = app(TenantContext::class);
        $context->clear();

        try {
            $user = $request->user();
            abort_unless($user instanceof User, 403);
            $context->activate($user, $tenant);

            $filters = app(ReportExportToken::class)->consume($request->input('scope'));

            return app(ReportExportService::class)->download(
                $filters['from'], $filters['to'], $filters['area'],
                $filters['report_type'], $filters['location_level'], $request->input('format')
            );
        } finally {
            $context->clear();
        }
    }
}
