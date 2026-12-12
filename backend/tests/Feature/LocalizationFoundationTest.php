<?php
namespace Tests\Feature;
use App\Support\Ui\LocaleRegistry;
use App\Http\Middleware\ResolveLocale;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Session\ArraySessionHandler;
use App\Models\User;
use Tests\TestCase;
final class LocalizationFoundationTest extends TestCase {
    public function test_locale_allowlist(): void {
        $r = app(LocaleRegistry::class);
        $this->assertSame('id', $r->resolve('id'));
        $this->assertSame('en', $r->resolve('../../id'));
        $this->assertFalse($r->supports(['id']));
    }
    public function test_session_locale_is_user_scoped_and_restored(): void {
        $r = app(LocaleRegistry::class);
        $session = new Store('test', new ArraySessionHandler(120));
        $session->put($r->sessionKey('1'), 'id');
        $request = Request::create('/app');
        $request->setLaravelSession($session);
        app()->setLocale('en');
        foreach ([1 => 'id', 2 => 'en'] as $id => $expected) {
            $user = new User(); $user->id = $id;
            $request->setUserResolver(fn () => $user);
            app(ResolveLocale::class)->handle($request, function () use ($expected) {
                $this->assertSame($expected, app()->getLocale());
                return response('ok');
            });
            $this->assertSame('en', app()->getLocale());
        }
    }
    public function test_catalog_pilot_labels(): void {
        $this->assertSame('Terbuka', __('inspectra-ui.open', [], 'id'));
        $this->assertSame('Open', __('inspectra-ui.open', [], 'en'));
    }
}
