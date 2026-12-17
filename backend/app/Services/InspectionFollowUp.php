<?php

namespace App\Services;

use App\Models\{CorrectiveFinding,InspectionExecution,InspectionTask};
use App\Services\Saas\CommercialGate;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Follow-up is not an edit of the original approved result. */
final class InspectionFollowUp
{
    private function tenant(): string { return app(TenantContext::class)->id(); }

    public function canRead(): bool {
        $p=app(TenantPermissions::class);
        return $p->allows('assets.view') && $p->allows('templates.view')
            && app(CommercialGate::class)->allows('inspections.execute','read');
    }
    public function canRepair(): bool {
        return $this->canRead() && app(TenantPermissions::class)->allows('inspections.verify');
    }
    public function canRequest(): bool {
        return $this->canRepair() && app(TenantPermissions::class)->allows('schedules.manage');
    }
    public function query(): Builder {
        abort_unless($this->canRead(),403);
        return CorrectiveFinding::query()->select('corrective_findings.*','a.code as asset_code','a.name as asset_name',
            't.id as task_id','t.asset_id as asset_id','t.version_id as version_id','f.detail as source_detail',
            'res.method as resolution_method','res.note as resolution_note','res.resolved_at','res.recheck_submission_id')
            ->join('inspection_findings as f',fn($j)=>$j->on('f.tenant_id','=','corrective_findings.tenant_id')->on('f.submission_id','=','corrective_findings.submission_id')->on('f.question_id','=','corrective_findings.question_id'))
            ->join('inspection_submissions as s',fn($j)=>$j->on('s.tenant_id','=','f.tenant_id')->on('s.id','=','f.submission_id'))
            ->join('inspection_executions as e',fn($j)=>$j->on('e.tenant_id','=','s.tenant_id')->on('e.id','=','s.execution_id'))
            ->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','e.tenant_id')->on('t.id','=','e.task_id'))
            ->join('assets as a',fn($j)=>$j->on('a.tenant_id','=','t.tenant_id')->on('a.id','=','t.asset_id'))
            ->join('inspection_reviews as r',fn($j)=>$j->on('r.tenant_id','=','s.tenant_id')->on('r.submission_id','=','s.id'))
            ->leftJoin('inspection_finding_resolutions as res',fn($j)=>$j->on('res.tenant_id','=','corrective_findings.tenant_id')->on('res.finding_id','=','corrective_findings.id'))
            ->where('r.decision','approve')->whereColumn('r.reviewer_id','!=','s.inspector_id')
            ->whereColumn('s.inspector_id','e.inspector_id')->where('e.status','completed')->where('t.status','completed')
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('inspection_submissions as newer')->whereColumn('newer.tenant_id','s.tenant_id')->whereColumn('newer.execution_id','s.execution_id')->whereColumn('newer.revision','>','s.revision'))
            ->where('corrective_findings.tenant_id',$this->tenant())
            ->whereIn('t.id',app(InspectionTaskAssignment::class)->visible(InspectionTask::query())->select('inspection_tasks.id'));
    }
    public function record(string $id): CorrectiveFinding {
        return $this->query()->where('corrective_findings.id',$id)->firstOrFail();
    }
    private function rechecks(string $submission) {
        return DB::table('inspection_rechecks as ir')->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','ir.tenant_id')->on('t.id','=','ir.task_id'))
            ->where('ir.tenant_id',$this->tenant())->where('ir.original_submission_id',$submission);
    }
    public function data(CorrectiveFinding $f, bool $detail=false): array {
        $source=json_decode($f->source_detail,true,512,JSON_THROW_ON_ERROR);
        $data=['id'=>$f->id,'asset_id'=>$f->asset_id,'asset_code'=>$f->asset_code,'asset_name'=>$f->asset_name,
            'question'=>$source['label']??'', 'actual'=>$source['actual']??null,'reason'=>$source['reason']??null,
            'status'=>$f->status,'opened_at'=>$f->opened_at?->utc()->toIso8601String(),
            'resolution_method'=>$f->resolution_method,'resolution_note'=>$f->resolution_note,
            'resolved_at'=>$f->resolved_at===null?null:\Illuminate\Support\Carbon::parse($f->resolved_at,'UTC')->toIso8601String()];
        if ($detail) {
            $linked=$this->rechecks($f->submission_id)->orderByDesc('ir.requested_at')->orderByDesc('ir.id')->first(['ir.task_id','t.status']);
            $data+=['recheck_task_id'=>$linked?->task_id,'recheck_status'=>$linked?->status,
                'can_repair'=>$f->status==='open' && $this->canRepair(),
                'can_reinspect'=>$f->status==='open' && $this->canRequest() && !$this->rechecks($f->submission_id)->whereIn('t.status',['pending','in_progress','submitted'])->exists()];
        }
        return $data;
    }
    public function inspectors(): array {
        abort_unless($this->canRequest(),403);
        return app(InspectionTaskAssignment::class)->options();
    }
    private function note(string $note): string {
        $note=trim($note);
        validator(['note'=>$note],['note'=>'required|string|max:2000'])->validate();
        return $note;
    }
    private function lockFinding(string $id): object {
        $f=DB::table('corrective_findings')->where('tenant_id',$this->tenant())->where('id',$id)->lockForUpdate()->first();
        abort_unless($f && $f->status==='open',409);
        return $f;
    }
    private function close(object $f,string $method,?string $note,?string $submission=null): void {
        DB::table('inspection_finding_resolutions')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$this->tenant(),
            'finding_id'=>$f->id,'actor_id'=>auth()->id(),'method'=>$method,'note'=>$note,'resolved_at'=>now('UTC'),
            'recheck_submission_id'=>$submission]);
        abort_unless(DB::table('corrective_findings')->where('tenant_id',$this->tenant())->where('id',$f->id)->where('status','open')
            ->update(['status'=>'closed','updated_at'=>now('UTC')])===1,409);
    }
    public function markRepaired(string $id,string $note): array {
        abort_unless($this->canRepair(),403);
        $note=$this->note($note);
        return DB::transaction(function()use($id,$note){
            abort_unless($this->canRepair(),403);
            $this->record($id);
            $this->close($this->lockFinding($id),'manual',$note);
            return $this->data($this->record($id),true);
        },3);
    }
    public function requestReinspection(string $id,int $inspector,string $note): array {
        abort_unless($this->canRequest(),403);
        $note=$this->note($note);
        validator(['inspector'=>$inspector],['inspector'=>'required|integer|min:1'])->validate();
        return DB::transaction(function()use($id,$inspector,$note){
            abort_unless($this->canRequest(),403);
            $record=$this->record($id);
            $original=InspectionTask::query()->lockForUpdate()->findOrFail($record->task_id);
            $this->lockFinding($id);
            abort_if($this->rechecks($record->submission_id)->whereIn('t.status',['pending','in_progress','submitted'])->exists(),409);
            // Normal task validation ensures active asset, active assignment and published pinned template.
            $task=new InspectionTask(['schedule_id'=>null,'asset_id'=>$original->asset_id,'version_id'=>$original->version_id,'due_at'=>now('UTC')]);
            $task->source='manual';$task->created_by=auth()->id();$task->instructions=$note;$task->saveOrFail();
            app(InspectionTaskAssignment::class)->assign($task->id,$inspector);
            DB::table('inspection_rechecks')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$this->tenant(),
                'original_submission_id'=>$record->submission_id,'task_id'=>$task->id,'requested_by'=>auth()->id(),'note'=>$note,'requested_at'=>now('UTC')]);
            return $this->data($this->record($id),true);
        },3);
    }
    /** Called only within normal independent review transaction, after approval. */
    public function afterApproval(string $taskId,string $submissionId): void {
        $link=DB::table('inspection_rechecks')->where('tenant_id',$this->tenant())->where('task_id',$taskId)->first();
        if (!$link) return;
        app(TenantPermissions::class)->authorize('inspections.verify');
        $task=InspectionTask::query()->findOrFail($taskId);
        $execution=InspectionExecution::query()->where('task_id',$taskId)->firstOrFail();
        $s=DB::table('inspection_submissions')->where('tenant_id',$this->tenant())->where('id',$submissionId)->where('execution_id',$execution->id)->first();
        $review=DB::table('inspection_reviews')->where('tenant_id',$this->tenant())->where('submission_id',$submissionId)->where('decision','approve')->first();
        abort_unless($s && $review && (int)$review->reviewer_id===(int)auth()->id() && (int)$review->reviewer_id!==(int)$s->inspector_id && $task->status==='completed' && $execution->status==='completed',409);
        $source=DB::table('inspection_submissions as s')->join('inspection_executions as e',fn($j)=>$j->on('e.tenant_id','=','s.tenant_id')->on('e.id','=','s.execution_id'))
            ->join('inspection_tasks as t',fn($j)=>$j->on('t.tenant_id','=','e.tenant_id')->on('t.id','=','e.task_id'))
            ->where('s.tenant_id',$this->tenant())->where('s.id',$link->original_submission_id)->first(['t.asset_id','t.version_id']);
        abort_unless($source && $source->asset_id===$task->asset_id && $source->version_id===$task->version_id,409);
        $answers=json_decode($s->answer_manifest,true,512,JSON_THROW_ON_ERROR);
        $questions=array_column($execution->template_snapshot['questions'],null,'id');
        foreach (DB::table('corrective_findings')->where('tenant_id',$this->tenant())->where('submission_id',$link->original_submission_id)->where('status','open')->orderBy('id')->lockForUpdate()->get() as $f) {
            $q=$questions[$f->question_id]??null;$value=$answers[$f->question_id]??null;
            if (!$q || $value===null || !in_array($q['type'],['pass_fail_na','boolean','number','date'],true)) continue;
            if ($q['type']==='pass_fail_na' && $value!=='pass') continue;
            $result=InspectionQuestionRules::answer($q['type'],$q['config']??[],$value,false);
            if ($result['value']!==null && !$result['finding']) $this->close($f,'reinspection',null,$submissionId);
        }
    }
}
