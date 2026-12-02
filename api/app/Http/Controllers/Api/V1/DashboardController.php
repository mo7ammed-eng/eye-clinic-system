<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\QueueEntry;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request)
    {
        $today = now()->toDateString();
        $isDoctor = $request->user()?->hasRole('doctor');

        $recentEncounters = Encounter::with('patient:id,full_name')
            ->latest('visited_at')
            ->limit(5)
            ->get(['id','patient_id','visited_at','diagnosis']);

        if (!$isDoctor) {
            $recentEncounters->makeHidden(['diagnosis']);
        }

        return response()->json([
            'today_appointments' => Appointment::whereDate('appointment_date',$today)->count(),
            'today_checked_in' => Appointment::whereDate('appointment_date',$today)->whereIn('status',['checked_in','in_progress','completed'])->count(),
            'waiting_now' => QueueEntry::whereDate('queue_date',$today)->where('status','waiting')->count(),
            'in_consultation' => QueueEntry::whereDate('queue_date',$today)->where('status','in_consultation')->count(),
            'completed_today' => QueueEntry::whereDate('queue_date',$today)->where('status','completed')->count(),
            'total_patients' => Patient::count(),
            'encounters_this_month' => Encounter::whereMonth('visited_at', now()->month)->whereYear('visited_at', now()->year)->count(),
            'upcoming_appointments' => Appointment::with('patient:id,full_name,phone')->whereDate('appointment_date',$today)->whereNotIn('status',['cancelled','completed','no_show'])->orderBy('appointment_time')->limit(8)->get(),
            'recent_encounters' => $recentEncounters,
        ]);
    }
}