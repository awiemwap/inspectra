<x-filament-panels::page>
 <div class="space-y-4">
 <x-filament::section heading="Finding detail">
 <dl class="space-y-2">
 @foreach(['Finding ID'=>$finding->id,'Asset code'=>$finding->asset_code,'Asset name'=>$finding->asset_name,'Area'=>$finding->area_name,'Status'=>$finding->status,'Severity'=>$finding->severity,'Opened (UTC)'=>$finding->opened_at,'Revision'=>$finding->revision,'Question'=>$detail['label']??null,'Reason'=>$detail['reason']??null,'Actual'=>$detail['actual']??null,'Reference'=>$detail['reference']??null,'Unit'=>$detail['unit']??null,'Recommendation'=>$detail['recommendation']??null] as $label=>$value)
 <div><dt class="text-sm font-medium text-gray-500">{{ $label }}</dt><dd class="break-words">{{ is_array($value)||is_bool($value)?json_encode($value,JSON_UNESCAPED_UNICODE):($value??'—') }}</dd></div>
 @endforeach
 </dl>
 </x-filament::section>
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('result',['record'=>$finding->task_id])">Source inspection</x-filament::button>
 <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">Back to registry</x-filament::button>
 </div>
</x-filament-panels::page>
