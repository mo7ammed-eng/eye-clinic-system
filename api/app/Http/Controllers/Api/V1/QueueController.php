<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->string('date')->value() ?: now()->toDateString();
        $entries = QueueEntry::with(['patient:id,full_name,medical_record_number','appointment:id,appointment_time,status'])
            ->whereDate('queue_date', $date)
            ->orderByRaw("CASE status WHEN 'in_consultation' THEN 1 WHEN 'called' THEN 2 WHEN 'waiting' THEN 3 WHEN 'skipped' THEN 4 WHEN 'completed' THEN 5 WHEN 'cancelled' THEN 6 WHEN 'no_show' THEN 7 ELSE 8 END")
            ->orderBy('queue_number')
            ->get();
        return response()->json(['date'=>$date,'entries'=>$entries]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'appointment_id' => ['nullable','integer','exists:appointments,id'],
            'patient_id' => ['required','integer','exists:patients,id'],
            'priority' => ['nullable', Rule::in(['normal','urgent'])],
        ]);
        $entry = DB::transaction(function() use ($request, $data) {
            $date = now()->toDateString();
            if (!empty($data['appointment_id'])) {
                $appt = Appointment::whereKey($data['appointment_id'])->lockForUpdate()->firstOrFail();
                if ((int)$appt->patient_id !== (int)$data['patient_id']) abort(response()->json(['message'=>'Appointment patient mismatch'],422));
                $existing = QueueEntry::where('appointment_id',$appt->id)->whereDate('queue_date',$date)->lockForUpdate()->first();
                if ($existing && !in_array($existing->status,['cancelled','no_show'],true)) return $existing;
            }
            $existingPatient = QueueEntry::where('patient_id',$data['patient_id'])->whereDate('queue_date',$date)->whereIn('status',['waiting','called','in_consultation'])->lockForUpdate()->first();
            if ($existingPatient) abort(response()->json(['message'=>'Patient already in active queue'],422));

            $max = QueueEntry::whereDate('queue_date',$date)->lockForUpdate()->max('queue_number') ?? 0;
            $entry = QueueEntry::create([
                'appointment_id' => $data['appointment_id'] ?? null,
                'patient_id' => $data['patient_id'],
                'queue_date' => $date,
                'queue_number' => $max + 1,
                'status' => 'waiting',
                'priority' => $data['priority'] ?? 'normal',
                'checked_in_at' => now(),
                'created_by' => $request->user()->id,
            ]);
            if ($entry->appointment_id) {
                Appointment::where('id',$entry->appointment_id)->whereIn('status',['pending','confirmed'])->update(['status'=>'checked_in']);
            }
            return $entry;
        }, 3);
        AuditService::log($request,'queue.checked_in',$entry,[], $entry->only(['id','appointment_id','patient_id','queue_date','queue_number','status','priority']));
        return response()->json($entry->load('patient:id,full_name,medical_record_number'),201);
    }

    public function callNext(Request $request)
    {
        $entry = DB::transaction(function() use ($request) {
            $date = now()->toDateString();
            $active = QueueEntry::whereDate('queue_date',$date)->whereIn('status',['called','in_consultation'])->lockForUpdate()->first();
            if ($active) abort(response()->json(['message'=>'An active queue entry already exists'],422));
            $next = QueueEntry::whereDate('queue_date',$date)->where('status','waiting')
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 ELSE 1 END")->orderBy('queue_number')->lockForUpdate()->first();
            if (!$next) return null;
            $old = $next->only(['id','status','called_at']);
            $next->update(['status'=>'called','called_at'=>now()]);
            AuditService::log($request,'queue.called',$next,$old,$next->only(['id','status','called_at']));
            return $next;
        }, 3);
        if (!$entry) return response()->json(['message'=>'No waiting patients'],404);
        return response()->json($entry->load('patient:id,full_name,medical_record_number'));
    }

    public function start(Request $request, QueueEntry $queue)
    {
        $entry = DB::transaction(function() use ($request,$queue) {
            $queue = QueueEntry::whereKey($queue->id)->lockForUpdate()->firstOrFail();
            $date = now()->toDateString();
            if ($queue->queue_date?->toDateString() !== $date) {
                abort(response()->json(['message'=>'Only today\'s queue entries can be started'],422));
            }
            if ($queue->status !== 'called') {
                abort(response()->json(['message'=>'Only called queue entries can be started'],422));
            }
            $active = QueueEntry::whereDate('queue_date',$date)
                ->where('id','!=',$queue->id)
                ->whereIn('status',['called','in_consultation'])
                ->lockForUpdate()
                ->first();
            if ($active) {
                abort(response()->json(['message'=>'Another active queue entry must be completed or resolved first'],422));
            }
            $old = $queue->only(['id','status','started_at']);
            $queue->update(['status'=>'in_consultation','started_at'=>now()]);
            if ($queue->appointment_id) Appointment::where('id',$queue->appointment_id)->update(['status'=>'in_progress']);
            AuditService::log($request,'queue.started',$queue,$old,$queue->only(['id','status','started_at']));
            return $queue;
        }, 3);
        return response()->json($entry->load('patient:id,full_name,medical_record_number'));
    }

    public function complete(Request $request, QueueEntry $queue)
    {
        $entry = DB::transaction(function() use ($request,$queue) {
            $queue = QueueEntry::whereKey($queue->id)->lockForUpdate()->firstOrFail();
            if (!in_array($queue->status,['in_consultation','called'],true)) {
                abort(response()->json(['message'=>'Invalid status transition'],422));
            }
            $old = $queue->only(['id','status','completed_at']);
            $queue->update(['status'=>'completed','completed_at'=>now()]);
            if ($queue->appointment_id) Appointment::where('id',$queue->appointment_id)->update(['status'=>'completed']);
            AuditService::log($request,'queue.completed',$queue,$old,$queue->only(['id','status','completed_at']));
            return $queue;
        }, 3);
        return response()->json($entry->load('patient:id,full_name,medical_record_number'));
    }

    public function skip(Request $request, QueueEntry $queue)
    {
        $data = $request->validate(['reason'=>['nullable','string','max:255']]);
        $entry = DB::transaction(function() use ($request,$queue,$data) {
            $queue = QueueEntry::whereKey($queue->id)->lockForUpdate()->firstOrFail();
            if (!in_array($queue->status,['waiting','called'],true)) abort(response()->json(['message'=>'Invalid status transition'],422));
            $old = $queue->only(['id','status','skip_reason']);
            $queue->update(['status'=>'skipped','skip_reason'=>$data['reason'] ?? null]);
            AuditService::log($request,'queue.skipped',$queue,$old,$queue->only(['id','status','skip_reason']));
            return $queue;
        }, 3);
        return response()->json($entry->load('patient:id,full_name,medical_record_number'));
    }

    public function display(Request $request)
    {
        $date = now()->toDateString();
        $current = QueueEntry::whereDate('queue_date',$date)->whereIn('status',['called','in_consultation'])->orderByRaw("CASE status WHEN 'in_consultation' THEN 0 ELSE 1 END")->orderBy('called_at','desc')->first();
        $waiting = QueueEntry::whereDate('queue_date',$date)->where('status','waiting')->orderByRaw("CASE priority WHEN 'urgent' THEN 0 ELSE 1 END")->orderBy('queue_number')->limit(10)->get(['queue_number','priority']);
        return response()->json([
            'date'=>$date,
            'current' => $current ? ['queue_number'=>$current->queue_number,'status'=>$current->status] : null,
            'waiting' => $waiting,
        ]);
    }
}