<x-filament-panels::page>
 <h2>{{ $snapshot['title'] }} — Revision {{ $submission->revision }}</h2>
 <p>Score: {{ $summary['score'] ?? 'Not scored' }} · Pass: {{ $summary['pass'] }} · Fail: {{ $summary['fail'] }} · N/A: {{ $summary['na'] }}</p>
 @foreach($snapshot['questions'] as $q)
 <section class="rounded border p-3"><h3>{{ $q['label'] }}</h3>
 @php($v=$answers[$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 <img alt="Evidence" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $evidence[$q['id']]['data']??'' }}"><p>SHA-256: {{ $v['sha256'] }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v??'Not answered') }}</p> @endif
 </section>
 @endforeach
 <h3>Findings ({{ count($findings) }})</h3>
 @foreach($findings as $f)<p>{{ $f['label'] }} — {{ $f['reason'] }} — {{ $f['severity'] }}</p>@endforeach
 <textarea wire:model="notes" maxlength="2000" class="w-full rounded border p-2 bg-transparent" placeholder="Review notes (required for return)"></textarea>
 @error('notes')<p>{{ $message }}</p>@enderror
 <x-filament::button wire:click="decide('approve')" wire:confirm="Approve this revision?">Approve inspection</x-filament::button>
 <x-filament::button color="danger" wire:click="decide('return')" wire:confirm="Return for correction?">Return for correction</x-filament::button>
</x-filament-panels::page>
