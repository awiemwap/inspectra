<x-filament-panels::page>
    <p>{{ \App\Services\Saas\CommercialLabels::get('state', $usage['state']) }}</p>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($usage['rows'] as $row)
            <x-filament::section icon="heroicon-o-chart-pie" icon-color="primary" icon-size="md">
                <x-slot name="heading">{{ $row['label'] }}</x-slot>
                <p>{{ number_format($row['used']) }} / {{ $row['limit'] === null ? __('inspectra-ui.saas_usage_unlimited') : number_format($row['limit']) }}</p>
                @if($row['reserved']>0)<p>{{ __('inspectra-ui.invite_reserved',['count'=>$row['reserved']]) }}</p>@endif
                @if($row['limit'] !== null && $row['used'] >= $row['limit'])
                    <p>{{ __('inspectra-ui.saas_usage_full') }}</p>
                @endif
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
