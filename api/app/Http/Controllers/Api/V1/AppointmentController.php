<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicClosure;
use App\Models\ClinicSchedule;
use App\Models\Patient;
use App\Services\AuditService;
use App\Services\BookingTokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function availability(Request $request)
    {
        $data = $request->validate(['date' => ['required', 'date']]);
        $date = Carbon::parse($data['date'])->startOfDay();
        $weekday = (int) $date->dayOfWeek;
        $schedule = ClinicSchedule::query()->where('day_of_week', $weekday)->where('is_active', true)->first();
        if (! $schedule) {
            return response()->json(['date' => $date->toDateString(), 'slots' => []]);
        }
        $isClosed = ClinicClosure::query()->whereDate('date', $date->toDateString())->exists();
        if ($isClosed) {
            return response()->json(['date' => $date->toDateString(), 'slots' => []]);
        }

        $booked = Appointment::query()
            ->whereDate('appointment_date', $date->toDateString())
            ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
            ->pluck('appointment_time')
            ->map(fn ($d) => Carbon::parse($d)->format('H:i'))
            ->all();

        $start = Carbon::parse($date->toDateString().' '.$schedule->start_time);
        $end = Carbon::parse($date->toDateString().' '.$schedule->end_time);
        $interval = max(5, (int) $schedule->slot_duration_minutes);
        $slots = [];
        for ($cursor = $start->copy(); $cursor->lt($end); $cursor->addMinutes($interval)) {
            $time = $cursor->format('H:i');
            $slots[] = ['time' => $time, 'available' => ! in_array($time, $booked, true) && $cursor->isFuture()];
        }

        return response()->json(['date' => $date->toDateString(), 'slots' => $slots]);
    }

    public function index(Request $request)
    {
        $query = Appointment::query()->with(['patient', 'creator', 'encounter']);
        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->string('date'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $appointments = $query->orderBy('appointment_date')->orderBy('appointment_time')->paginate(25);

        $user = $request->user();
        $appointments->getCollection()->transform(fn (Appointment $appointment) => $this->serializeAppointment($appointment, $user));

        return $appointments;
    }

    public function store(Request $request)
    {
        $isPublic = ! $request->user();
        $rules = [
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:120'],
            'booking_token' => [$isPublic ? 'required' : 'nullable', 'string'],
            'patient_id' => [$isPublic ? 'prohibited' : 'required', 'integer', 'exists:patients,id'],
            'source' => ['nullable', Rule::in(['reception', 'online', 'phone'])],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show', 'rescheduled'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => [$isPublic ? 'prohibited' : 'nullable', 'string'],
            'phone' => [$isPublic ? 'required' : 'nullable', 'string', 'max:30'],
        ];
        $data = $request->validate($rules);

        if ($isPublic) {
            $patientId = BookingTokenService::verifyWithoutPatient($data['booking_token'], $data['phone']);
            if (! $patientId) {
                return response()->json(['message' => 'Invalid or expired booking token'], 422);
            }
            $patient = Patient::find($patientId);
            if (! $patient) {
                return response()->json(['message' => 'Invalid or expired booking token'], 422);
            }
            $data['patient_id'] = $patient->id;
            $data['status'] = 'pending';
            $data['source'] = 'online';
        } else {
            $data['status'] = $data['status'] ?? 'confirmed';
            $data['source'] = $data['source'] ?? 'reception';
            $data['created_by'] = $request->user()->id;
        }

        $appointment = DB::transaction(function () use ($request, $data, $isPublic) {
            $conflict = Appointment::query()
                ->whereDate('appointment_date', $data['appointment_date'])
                ->where('appointment_time', $data['appointment_time'])
                ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
                ->lockForUpdate()
                ->exists();
            if ($conflict) {
                abort(response()->json(['message' => 'Slot already booked'], 422));
            }
            $appointment = Appointment::create($data);
            AuditService::log($request, $isPublic ? 'appointment.public_created' : 'appointment.created', $appointment, [], $appointment->toArray());

            return $appointment;
        });

        $appointment->load('patient', 'creator');

        if ($isPublic) {
            return response()->json($this->publicReceipt($appointment), 201);
        }

        return response()->json($this->serializeAppointment($appointment, $request->user()), 201);
    }

    public function show(Request $request, Appointment $appointment)
    {
        $appointment->load('patient', 'creator', 'encounter');

        return $this->serializeAppointment($appointment, $request->user());
    }

    public function update(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'appointment_date' => ['sometimes', 'date'],
            'appointment_time' => ['sometimes', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:120'],
            'status' => ['sometimes', Rule::in(['pending', 'confirmed', 'checked_in', 'in_progress', 'completed', 'cancelled', 'no_show', 'rescheduled'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $before = $appointment->toArray();
        $appointment->update($data);
        $appointment->load('patient', 'creator');
        AuditService::log($request, 'appointment.updated', $appointment, $before, $appointment->toArray());

        return $this->serializeAppointment($appointment, $request->user());
    }

    public function destroy(Request $request, Appointment $appointment)
    {
        $before = $appointment->toArray();
        $appointment->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $request->user()?->id, 'cancellation_reason' => $request->input('reason')]);
        AuditService::log($request, 'appointment.cancelled', $appointment, $before, $appointment->fresh()->toArray());

        return ['message' => 'Cancelled'];
    }

    public function checkIn(Request $request, Appointment $appointment)
    {
        $before = $appointment->toArray();
        $appointment->update(['status' => 'checked_in']);
        $appointment->load('patient', 'creator');
        AuditService::log($request, 'appointment.checked_in', $appointment, $before, $appointment->fresh()->toArray());

        return $this->serializeAppointment($appointment, $request->user());
    }

    private function publicReceipt(Appointment $appointment): array
    {
        return [
            'id' => $appointment->id,
            'appointment_date' => optional($appointment->appointment_date)->toDateString(),
            'appointment_time' => $appointment->appointment_time,
        ];
    }

    private function serializeAppointment(Appointment $appointment, $user): array
    {
        $isDoctor = $user?->hasRole('doctor');

        $payload = $appointment->toArray();
        if (! $isDoctor) {
            unset($payload['encounter'], $payload['notes'], $payload['cancellation_reason']);
        }

        return $payload;
    }
}
