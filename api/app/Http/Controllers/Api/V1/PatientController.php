<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = Patient::query()->withCount(['appointments','encounters'])->latest();
        if ($search = $request->string('search')->trim()->value()) {
            $q->where(function($qq) use ($search) {
                $qq->where('full_name','like',"%{$search}%")
                   ->orWhere('phone','like',"%{$search}%")
                   ->orWhere('medical_record_number','like',"%{$search}%")
                   ->orWhere('national_id','like',"%{$search}%");
            });
        }
        $paginator = $q->paginate(min((int)$request->integer('per_page', 15), 100));
        $paginator->getCollection()->transform(fn(Patient $p) => $this->patientSummary($p));
        return response()->json($paginator);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['created_by'] = $request->user()->id;
        $data['medical_record_number'] = $data['medical_record_number'] ?? $this->nextMrn();
        $patient = Patient::create($data);
        AuditService::log($request, 'patient.created', $patient, [], $this->auditPatient($patient));
        return response()->json($this->patientSummary($patient, true), 201);
    }

    public function show(Request $request, Patient $patient)
    {
        $patient->load(['appointments' => fn($q)=>$q->latest()->limit(20)]);
        $isDoctor = $request->user()->hasRole('doctor');
        if ($isDoctor) {
            $patient->load(['encounters' => fn($q)=>$q->with(['doctor:id,name','eyeExamination','prescriptions'])->latest()->limit(20)]);
        }
        AuditService::log($request, $isDoctor ? 'patient.viewed_with_medical' : 'patient.viewed', $patient, [], ['id'=>$patient->id]);
        return response()->json($this->patientDetail($patient, $isDoctor));
    }

    public function update(Request $request, Patient $patient)
    {
        $old = $this->auditPatient($patient);
        $data = $this->validateData($request, $patient->id);
        $patient->update($data);
        $fresh = $patient->fresh();
        AuditService::log($request, 'patient.updated', $patient, $old, $this->auditPatient($fresh));
        return response()->json($this->patientSummary($fresh, true));
    }

    public function destroy(Request $request, Patient $patient)
    {
        $old = $this->auditPatient($patient);
        $patient->delete();
        AuditService::log($request, 'patient.deleted', $patient, $old);
        return response()->json(['message'=>'Deleted']);
    }

    private function validateData(Request $request, ?int $id = null): array
    {
        $rules = [
            'medical_record_number' => ['nullable','string','max:50', Rule::unique('patients','medical_record_number')->ignore($id)],
            'full_name' => ['required','string','max:255'],
            'date_of_birth' => ['nullable','date','before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male','female','other'])],
            'phone' => ['nullable','string','max:30'],
            'email' => ['nullable','email','max:255'],
            'national_id' => ['nullable','string','max:50', Rule::unique('patients','national_id')->ignore($id)],
            'address' => ['nullable','string','max:1000'],
            'emergency_contact_name' => ['nullable','string','max:255'],
            'emergency_contact_phone' => ['nullable','string','max:30'],
            'notes' => ['nullable','string'],
        ];

        if ($request->user()?->hasRole('doctor')) {
            $rules['allergies'] = ['nullable','string'];
            $rules['medical_history'] = ['nullable','string'];
        }

        return $request->validate($rules);
    }

    private function patientSummary(Patient $p, bool $includeMedicalForDoctor = false): array
    {
        $data = $p->only(['id','medical_record_number','full_name','date_of_birth','gender','phone','email','created_at','updated_at']);
        $data['appointments_count'] = $p->appointments_count ?? $p->appointments()->count();
        $data['encounters_count'] = $p->encounters_count ?? $p->encounters()->count();
        if ($includeMedicalForDoctor && request()->user()?->hasRole('doctor')) {
            $data += $p->only(['allergies','medical_history','notes','address','emergency_contact_name','emergency_contact_phone','national_id']);
        }
        return $data;
    }

    private function patientDetail(Patient $p, bool $isDoctor): array
    {
        $data = $this->patientSummary($p, $isDoctor);
        $data['appointments'] = $p->appointments->map(fn($a)=>$a->only(['id','appointment_date','appointment_time','status','reason']))->values();
        if ($isDoctor) {
            $data += $p->only(['allergies','medical_history','notes','address','emergency_contact_name','emergency_contact_phone','national_id']);
            $data['encounters'] = $p->encounters;
        }
        return $data;
    }

    private function auditPatient(Patient $p): array
    {
        return $p->only(['id','medical_record_number','full_name','date_of_birth','gender']);
    }

    private function nextMrn(): string
    {
        $last = Patient::withTrashed()->max('id') ?? 0;
        return 'MRN-' . str_pad((string)($last + 1), 6, '0', STR_PAD_LEFT);
    }
}