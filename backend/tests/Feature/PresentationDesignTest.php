<?php

namespace Tests\Feature;

use Tests\TestCase;

final class PresentationDesignTest extends TestCase
{
    private function css(): string
    {
        return file_get_contents(resource_path('css/inspectra/enterprise-ui.css'));
    }

    public function test_enterprise_styles_import_after_existing_design_tokens(): void
    {
        $entry = file_get_contents(resource_path('css/filament/inspectra.css'));
        $base = strpos($entry, "@import '../inspectra/design-tokens.css';");
        $new = strpos($entry, "@import '../inspectra/enterprise-ui.css';");
        $this->assertNotFalse($base);
        $this->assertNotFalse($new);
        $this->assertGreaterThan($base, $new);
    }

    public function test_enterprise_styles_respect_theme_density_and_screen_only_scope(): void
    {
        $css = $this->css();
        foreach (['@media screen', 'body:has(.inspectra-theme-marker)', 'body.dark', 'var(--inspectra-primary)', 'var(--inspectra-radius)', 'var(--inspectra-spacing)', 'var(--inspectra-row-padding)', 'prefers-reduced-motion', 'forced-colors', 'focus-visible'] as $needle) {
            $this->assertStringContainsString($needle, $css);
        }
        $this->assertDoesNotMatchRegularExpression('/(?:^|[;{])\s*(?:display|visibility|pointer-events|position|z-index)\s*:/m', $css);
    }

    public function test_registration_and_verification_keep_native_post_contracts(): void
    {
        $register = file_get_contents(resource_path('views/inspectra/trial-register.blade.php'));
        $notice = file_get_contents(resource_path('views/inspectra/trial-notice.blade.php'));
        foreach ([$register, $notice] as $source) {
            $this->assertStringContainsString("asset('inspectra/public-ui.css')", $source);
            $this->assertStringContainsString('<form method="post"', $source);
            $this->assertStringContainsString('@csrf', $source);
            $this->assertStringContainsString('required', $source);
            $this->assertStringContainsString('type="submit"', $source);
        }
        $this->assertStringContainsString("route('inspectra.trial.register')", $register);
        $this->assertStringContainsString("route('inspectra.trial.resend')", $notice);
        $this->assertStringContainsString("'password_confirmation'=>", $register);
        $this->assertStringContainsString("url('/app/login')", $register);
        $this->assertStringContainsString('name="password" type="password" required', $notice);
    }

    public function test_invitation_retains_fragment_token_and_initial_disabled_submit(): void
    {
        $source = file_get_contents(resource_path('views/inspectra/member-invitation.blade.php'));
        foreach (['content="no-referrer"', "route('inspectra.invitation.accept',[],false)", '@csrf', 'name="token" id="invite-token"', 'id="invite-submit" type="submit" disabled', 'id="invite-missing" hidden', 'location.hash.slice(1)', "history.replaceState(null, '', location.pathname + location.search)", 'disabled = !valid', 'hidden = valid'] as $needle) {
            $this->assertStringContainsString($needle, $source);
        }
    }

    public function test_public_style_is_local_and_dashboard_metric_component_stays_localized(): void
    {
        $public = file_get_contents(public_path('inspectra/public-ui.css'));
        $this->assertStringContainsString('prefers-color-scheme: dark', $public);
        $this->assertStringContainsString(':focus-visible', $public);
        $this->assertDoesNotMatchRegularExpression('/(?:@import|url\s*\()/i', $public);
        $metric = file_get_contents(resource_path('views/components/inspectra/metric.blade.php'));
        $this->assertStringContainsString('LocaleFormat::percent($value)', $metric);
        $this->assertStringContainsString('LocaleFormat::number($value)', $metric);
        $emptyState = file_get_contents(resource_path('views/components/inspectra/empty-state.blade.php'));
        $this->assertStringContainsString("__('inspectra-ui.empty')", $emptyState);
    }
}
