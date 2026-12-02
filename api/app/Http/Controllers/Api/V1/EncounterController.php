<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\EyeExamination;
use App\Models\Prescription;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EncounterController extends Controller
{
    public function index(Request $request)
    {
        $q = Encounter::with(['patient:id,full_name,medical_record_number','doctor:id,name','eyeExamination','prescriptions'])->latest('visited_at');
        if ($pid = $request->integer('patient_id')) $q->where('patient_id',$pid);
        return response()->json($q->paginate(min((int)$request->integer('per_page',20),100)));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $this->assertAppointmentMatchesPatient($data['appointment_id'] ?? null, (int)$data['patient_id']);

        $encounter = DB::transaction(function() use ($request, $data) {
            $payload = collect($data)->except(['eye_examination','prescription'])->all();
            $payload['doctor_id'] = $request->user()->id;
            $encounter = Encounter::create($payload);
            if (!empty($data['eye_examination'])) {
                $encounter->eyeExamination()->create($this->eyeExamPayload($data['eye_examination']));
            }
            if (!empty($data['prescription']['items'])) {
                Prescription::create([
                    'encounter_id'=>$encounter->id,
                    'patient_id'=>$encounter->patient_id,
                    'doctor_id'=>$request->user()->id,
                    'items'=>$data['prescription']['items'],
                    'instructions'=>$data['prescription']['instructions'] ?? null,
                ]);
            }
            return $encounter;
        });
        AuditService::log($request,'encounter.created',$encounter,[],$encounter->toArray());
        return response()->json($encounter->load(['patient','doctor:id,name','eyeExamination','prescriptions']),201);
    }

    public function show(Request $request, Encounter $encounter)
    {
        $encounter->load(['patient','doctor:id,name','eyeExamination','prescriptions']);
        AuditService::log($request, 'encounter.viewed', $encounter, [], ['id'=>$encounter->id,'patient_id'=>$encounter->patient_id]);
        return response()->json($encounter);
    }

    public function update(Request $request, Encounter $encounter)
    {
        $old = $encounter->load('eyeExamination','prescriptions')->toArray();
        $data = $this->validateData($request, true);
        $appointmentId = array_key_exists('appointment_id', $data) ? $data['appointment_id'] : $encounter->appointment_id;
        $this->assertAppointmentMatchesPatient($appointmentId, (int)$encounter->patient_id);
        DB::transaction(function() use ($request,$encounter,$data){
            $encounter->update(collect($data)->except(['eye_examination','prescription'])->all());
            if (array_key_exists('eye_examination',$data)) {
                $encounter->eyeExamination()->updateOrCreate(
                    ['encounter_id'=>$encounter->id],
                    $this->eyeExamPayload($data['eye_examination'] ?? [])
                );
            }
            if (array_key_exists('prescription',$data) && !empty($data['prescription']['items'])) {
                $encounter->prescriptions()->delete();
                Prescription::create([
                    'encounter_id'=>$encounter->id,'patient_id'=>$encounter->patient_id,'doctor_id'=>$request->user()->id,
                    'items'=>$data['prescription']['items'],'instructions'=>$data['prescription']['instructions'] ?? null,
                ]);
            }
        });
        $fresh = $encounter->fresh()->load(['patient','doctor:id,name','eyeExamination','prescriptions']);
        AuditService::log($request,'encounter.updated',$encounter,$old,$fresh->toArray());
        return response()->json($fresh);
    }

    private function validateData(Request $request, bool $isUpdate = false): array
    {
        $sometimes = $isUpdate ? 'sometimes' : 'required';
        return $request->validate([
            'patient_id'=>[$isUpdate ? 'prohibited' : 'required','exists:patients,id'],
            'appointment_id'=>['nullable','exists:appointments,id'],
            'visited_at'=>[$sometimes,'date'],
            'chief_complaint'=>['nullable','string'],
            'diagnosis'=>['nullable','string'],
            'assessment'=>['nullable','string'],
            'plan'=>['nullable','string'],
            'notes'=>['nullable','string'],
            'eye_examination'=>['nullable','array'],
            'eye_examination.visual_acuity_od'=>['nullable','string','max:50'],
            'eye_examination.visual_acuity_os'=>['nullable','string','max:50'],
            'eye_examination.refraction_od_sphere'=>['nullable','string','max:20'],
            'eye_examination.refraction_od_cylinder'=>['nullable','string','max:20'],
            'eye_examination.refraction_od_axis'=>['nullable','string','max:20'],
            'eye_examination.refraction_od_add'=>['nullable','string','max:20'],
            'eye_examination.refraction_os_sphere'=>['nullable','string','max:20'],
            'eye_examination.refraction_os_cylinder'=>['nullable','string','max:20'],
            'eye_examination.refraction_os_axis'=>['nullable','string','max:20'],
            'eye_examination.refraction_os_add'=>['nullable','string','max:20'],
            'eye_examination.iop_od'=>['nullable','numeric','between:0,80'],
            'eye_examination.iop_os'=>['nullable','numeric','between:0,80'],
            'eye_examination.anterior_segment_od'=>['nullable','string'],
            'eye_examination.anterior_segment_os'=>['nullable','string'],
            'eye_examination.posterior_segment_od'=>['nullable','string'],
            'eye_examination.posterior_segment_os'=>['nullable','string'],
            'eye_examination.notes'=>['nullable','string'],
            'prescription'=>['nullable','array'],
            'prescription.items'=>['nullable','array'],
            'prescription.items.*.name'=>['required_with:prescription.items','string','max:255'],
            'prescription.items.*.dosage'=>['nullable','string','max:255'],
            'prescription.items.*.frequency'=>['nullable','string','max:255'],
            'prescription.items.*.duration'=>['nullable','string','max:255'],
            'prescription.items.*.notes'=>['nullable','string','max:255'],
            'prescription.instructions'=>['nullable','string'],
        ]);
    }

    private function eyeExamPayload(array $exam): array
    {
        return collect($exam)->only([
            'visual_acuity_od','visual_acuity_os','refraction_od_sphere','refraction_od_cylinder','refraction_od_axis','refraction_od_add',
            'refraction_os_sphere','refraction_os_cylinder','refraction_os_axis','refraction_os_add','iop_od','iop_os',
            'anterior_segment_od','anterior_segment_os','posterior_segment_od','posterior_segment_os','notes'
        ])->all();
    }

    private function assertAppointmentMatchesPatient($appointmentId, int $patientId): void
    {
        if (!$appointmentId) return;
        $appointment = Appointment::find($appointmentId);
        if (!$appointment || (int)$appointment->patient_id !== $patientId) {
            abort(response()->json(['message' => 'Appointment does not belong to the selected patient'], 422));
        }
    }
}