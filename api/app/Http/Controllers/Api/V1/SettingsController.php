<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClinicClosure;
use App\Models\ClinicSchedule;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function schedules() { return response()->json(ClinicSchedule::orderBy('day_of_week')->orderBy('start_time')->get()); }

    public function upsertSchedule(Request $request) {
        $data = $request->validate([
            'schedules'=>['required','array'],
            'schedules.*.day_of_week'=>['required','integer','between:0,6'],
            'schedules.*.start_time'=>['required','date_format:H:i'],
            'schedules.*.end_time'=>['required','date_format:H:i'],
            'schedules.*.slot_duration_minutes'=>['required','integer','min:5','max:120'],
            'schedules.*.capacity_per_slot'=>['required','integer','min:1','max:10'],
            'schedules.*.is_active'=>['boolean'],
        ]);
        foreach ($data['schedules'] as $i => $s) {
            if ($s['end_time'] <= $s['start_time']) {
                return response()->json(['message' => "Invalid schedule at index {$i}: end_time must be after start_time"], 422);
            }
        }
        DB::transaction(function() use ($data) {
            ClinicSchedule::query()->delete();
            foreach ($data['schedules'] as $s) { ClinicSchedule::create($s); }
        });
        AuditService::log($request,'settings.schedules.updated', null, [], ['count'=>count($data['schedules'])]);
        return $this->schedules();
    }

    public function closures() { return response()->json(ClinicClosure::orderBy('date','desc')->limit(100)->get()); }

    public function storeClosure(Request $request) {
        $data = $request->validate([
            'date'=>['required','date'],
            'start_time'=>['nullable','date_format:H:i'],
            'end_time'=>['nullable','date_format:H:i','required_with:start_time'],
            'reason'=>['nullable','string','max:255']
        ]);
        if (($data['start_time'] ?? null) && ($data['end_time'] ?? null) && $data['end_time'] <= $data['start_time']) {
            return response()->json(['message'=>'end_time must be after start_time'], 422);
        }
        $c = ClinicClosure::create($data);
        AuditService::log($request,'settings.closure.created',$c,[],$c->toArray());
        return response()->json($c,201);
    }

    public function deleteClosure(Request $request, ClinicClosure $closure) {
        $old=$closure->toArray(); $closure->delete(); AuditService::log($request,'settings.closure.deleted',null,$old, ['id'=>$old['id'] ?? null]);
        return response()->json(['message'=>'Deleted']);
    }

    public function auditLogs(Request $request) {
        $logs = AuditLog::with('user:id,name')->latest()->paginate(min((int)$request->integer('per_page',25),100));
        $logs->getCollection()->transform(function (AuditLog $log) {
            return [
                'id' => $log->id,
                'user' => $log->user ? ['id'=>$log->user->id,'name'=>$log->user->name] : null,
                'action' => $log->action,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'created_at' => $log->created_at,
            ];
        });
        return response()->json($logs);
    }
}