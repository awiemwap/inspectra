<x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md"><x-slot name="heading">{{ __('inspectra-ui.theme_history') }}</x-slot>
@foreach($events as $event)<p class="break-all">{{ $event->revision }} · {{ $event->actor_id }} · {{ $event->created_at }} UTC · {{ $event->previous_settings }} → {{ $event->new_settings }}</p>@endforeach
</x-filament::section>
