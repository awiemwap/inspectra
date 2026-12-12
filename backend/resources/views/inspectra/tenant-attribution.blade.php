@if($presentation['tenant'])
    <footer class="inspectra-tenant-footer">
        @if($presentation['tagline'] !== '')<span>{{ $presentation['tagline'] }}</span>@endif
        @unless($presentation['hide'])<span>{{ __('inspectra-ui.brand_powered_by') }}</span>@endunless
    </footer>
    <script>
        (() => {
            // Tenant appearance is authoritative, without overwriting Filament's global preference.
            const marker = document.querySelector('.inspectra-tenant-marker');
            if (!marker) return;
            const media = window.matchMedia('(prefers-color-scheme: dark)');
            const root = document.documentElement;
            const apply = () => {
                const mode = marker.dataset.appearance;
                const dark = mode === 'dark' || (mode === 'system' && media.matches);
                if (root.classList.contains('dark') !== dark) root.classList.toggle('dark', dark);
            };
            apply();
            const observer = new MutationObserver(apply);
            observer.observe(root, {attributes:true, attributeFilter:['class']});
            media.addEventListener('change', apply);
            window.addEventListener('pagehide', () => { observer.disconnect(); media.removeEventListener('change', apply); }, {once:true});
        })();
    </script>
@endif
